<?php

namespace tests\RavenDB\Test\Server\Documents\AI\Agents;

use RavenDB\Constants\DocumentsCollections;
use RavenDB\Constants\DocumentsMetadata;
use RavenDB\Documents\Commands\PutDocumentCommand;
use RavenDB\Documents\DocumentStoreInterface;
use RavenDB\Documents\Operations\AI\Agents\AddOrUpdateAiAgentOperation;
use RavenDB\Documents\Operations\AI\Agents\AiConversationDetailLevel;
use RavenDB\Documents\Operations\AI\Agents\AiAgentChatTrimmingConfiguration;
use RavenDB\Documents\Operations\AI\Agents\AiAgentHistoryConfiguration;
use RavenDB\Documents\Operations\AI\Agents\AiAgentParameter;
use RavenDB\Documents\Operations\AI\Agents\AiAgentParameterPolicy;
use RavenDB\Documents\Operations\AI\Agents\AiAgentParameterValueType;
use RavenDB\Documents\Operations\AI\Agents\AiAgentSummarizationByTokens;
use RavenDB\Documents\Operations\AI\Agents\AiAgentToolAction;
use RavenDB\Documents\Operations\AI\Agents\AiAgentToolQuery;
use RavenDB\Documents\Operations\AI\Agents\AiAgentToolQueryOptions;
use RavenDB\Documents\Operations\AI\Agents\GetConversationMessagesOptions;
use RavenDB\Exceptions\IllegalArgumentException;
use RavenDB\Type\Duration;

class AiAgentOperationsTest extends AiAgentTestBase
{
    public function testCanRoundTripAgentConfiguration(): void
    {
        $this->skipIfServerIsOlderThan72("Agent parameter policy and type");

        $store = $this->getDocumentStore();
        try {
            self::putChatConnectionString($store);

            $agent = self::disabledAgent();
            $agent->setIdentifier("shop-agent");
            $agent->setOutputSchema('{"type":"object","properties":{"Answer":{"type":"string"}},"required":["Answer"],"additionalProperties":false}');
            $agent->setMaxModelIterationsPerCall(7);
            $agent->getParameters()->append(new AiAgentParameter(
                "company",
                "the company of the current user",
                false,
                AiAgentParameterPolicy::forbidModelGeneration(),
                AiAgentParameterValueType::string()
            ));

            $query = new AiAgentToolQuery("RecentOrders", "Recent orders of the company", "from Orders where Company = \$company limit \$count");
            $query->setParametersSampleObject('{"count": 10}');
            $options = new AiAgentToolQueryOptions();
            $options->setAllowModelQueries(false);
            $options->setAddToInitialContext(true);
            $query->setOptions($options);
            $agent->getQueries()->append($query);

            $action = new AiAgentToolAction("StoreFeedback", "Store the feedback of the user");
            $action->setParametersSampleObject('{"Feedback": "text"}');
            $agent->getActions()->append($action);

            $tokens = new AiAgentSummarizationByTokens();
            $tokens->setMaxTokensBeforeSummarization(30000);
            $tokens->setMaxTokensAfterSummarization(2000);
            $agent->setChatTrimming(new AiAgentChatTrimmingConfiguration($tokens, new AiAgentHistoryConfiguration(Duration::ofDays(2))));

            $result = $store->ai()->createAgent($agent);
            $this->assertEquals("shop-agent", $result->getIdentifier());
            $this->assertGreaterThan(0, $result->getRaftCommandIndex());

            $fromServer = $store->ai()->getAgent("shop-agent");
            $this->assertNotNull($fromServer);

            $mapper = $store->getConventions()->getEntityMapper();
            $expected = $mapper->normalize($agent);
            $actual = $mapper->normalize($fromServer);
            unset($expected['ChatTrimming'], $actual['ChatTrimming']);
            $this->assertEquals($expected, $actual);
            $this->assertNotEmpty($fromServer->getChatTrimming()->getTokens()->getResultPrefix());

            $this->assertTrue($fromServer->isDisabled());
            $this->assertEquals(7, $fromServer->getMaxModelIterationsPerCall());
            $this->assertTrue($fromServer->getParameters()[0]->getPolicy()->isForbidModelGeneration());
            $this->assertTrue($fromServer->getParameters()[0]->getType()->isString());
            $this->assertFalse($fromServer->getParameters()[0]->isSendToModel());
            $this->assertTrue($fromServer->getQueries()[0]->getOptions()->getAddToInitialContext());
            $this->assertEquals("StoreFeedback", $fromServer->getActions()[0]->getName());
            $this->assertEquals(172800, $fromServer->getChatTrimming()->getHistory()->getHistoryExpirationInSec());
            $this->assertEquals(30000, $fromServer->getChatTrimming()->getTokens()->getMaxTokensBeforeSummarization());
        } finally {
            $store->close();
        }
    }

    public function testCreateAgentSerializesSampleObject(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::putChatConnectionString($store);

            $result = $store->ai()->createAgent(self::disabledAgent(), self::outputSample());

            $fromServer = $store->ai()->getAgent($result->getIdentifier());
            $this->assertEquals(self::outputSample(), json_decode($fromServer->getSampleObject(), true));
        } finally {
            $store->close();
        }
    }

    public function testConversationWithDisabledAgentReportsServerError(): void
    {
        $store = $this->getDocumentStore();
        try {
            self::putChatConnectionString($store);
            $result = $store->ai()->createAgent(self::disabledAgent(), self::outputSample());

            $conversation = $store->ai()->conversation($result->getIdentifier(), "Chats/");
            $conversation->setUserPrompt("hello");

            $this->expectExceptionMessage("is currently disabled");
            $conversation->run();
        } finally {
            $store->close();
        }
    }

    public function testCreateAgentRequiresSampleObjectOrSchema(): void
    {
        $store = $this->getDocumentStore();
        try {
            $this->expectException(IllegalArgumentException::class);
            $store->maintenance()->send(new AddOrUpdateAiAgentOperation(self::disabledAgent()));
        } finally {
            $store->close();
        }
    }

    public function testGetConversationMessagesOfUnknownConversationReturnsNull(): void
    {
        $this->skipIfServerIsOlderThan72("The conversation messages endpoint");

        $store = $this->getDocumentStore();
        try {
            $this->assertNull($store->ai()->getConversationMessages("Conversations/does-not-exist"));

            $options = new GetConversationMessagesOptions("Conversations/does-not-exist");
            $options->setAfter(new \DateTime("2026-01-01T10:00:00+02:00"));
            $options->setPageSize(5);
            $this->assertNull($store->ai()->forDatabase($store->getDatabase())->getConversationMessages($options));
        } finally {
            $store->close();
        }
    }

    public function testCanGetConversationMessagesDetailedView(): void
    {
        $this->skipIfServerIsOlderThan72("The conversation messages endpoint");

        $store = $this->getDocumentStore("t13_ai_conversations");
        try {
            self::storeConversation($store, "chats/1", "Hello, how are you?");

            $options = new GetConversationMessagesOptions("chats/1");
            $options->setDetailLevel(AiConversationDetailLevel::detailed());
            $options->setPageSize(50);
            $result = $store->ai()->getConversationMessages($options);

            $this->assertNotNull($result);
            $this->assertEquals("chats/1", $result->getConversationId());
            $this->assertEquals("test-agent", $result->getAgent());
            $this->assertNotNull($result->getTotalUsage());

            $messages = $result->getMessages()->getArrayCopy();
            $this->assertCount(3, $messages);
            $this->assertTrue($messages[0]->getRole()->isSystem());
            $this->assertTrue($messages[1]->getRole()->isUser());
            $this->assertEquals("Hello, how are you?", $messages[1]->getContent());
            $this->assertTrue($messages[2]->getRole()->isAssistant());

            for ($i = 1; $i < count($messages); $i++) {
                $this->assertGreaterThan($messages[$i - 1]->getTimestamp(), $messages[$i]->getTimestamp());
            }
        } finally {
            $store->close();
        }
    }

    public function testCanGetConversationMessagesSimpleView(): void
    {
        $this->skipIfServerIsOlderThan72("The conversation messages endpoint");

        $store = $this->getDocumentStore("t13_ai_conversations");
        try {
            self::storeConversation($store, "chats/2", "What is the weather?");

            $options = new GetConversationMessagesOptions("chats/2");
            $options->setDetailLevel(AiConversationDetailLevel::simple());
            $options->setPageSize(50);
            $result = $store->ai()->getConversationMessages($options);

            $this->assertNotNull($result);
            $this->assertNotEmpty($result->getMessages());
            foreach ($result->getMessages() as $message) {
                $this->assertTrue($message->getRole()->isUser() || $message->getRole()->isAssistant());
                $this->assertNotNull($message->getContent());
            }
        } finally {
            $store->close();
        }
    }

    public function testGetConversationMessagesByIdReturnsTheLatestMessages(): void
    {
        $this->skipIfServerIsOlderThan72("The conversation messages endpoint");

        $store = $this->getDocumentStore("t13_ai_conversations");
        try {
            self::storeConversation($store, "chats/7", "Hello!");

            $result = $store->ai()->getConversationMessages("chats/7");

            $this->assertNotNull($result);
            $this->assertEquals("chats/7", $result->getConversationId());
            $this->assertNotEmpty($result->getMessages());
        } finally {
            $store->close();
        }
    }

    private static function storeConversation(DocumentStoreInterface $store, string $conversationId, string $userPrompt): void
    {
        $usage = ["PromptTokens" => 10, "CompletionTokens" => 5, "TotalTokens" => 15, "CachedTokens" => 0, "ReasoningTokens" => 0];
        $conversation = [
            "Agent" => "test-agent",
            "Parameters" => null,
            "Messages" => [
                ["role" => "system", "content" => "You are a helpful test assistant.", "date" => "2026-01-01T10:00:00.0000000Z"],
                ["role" => "user", "content" => $userPrompt, "date" => "2026-01-01T10:00:01.0000000Z"],
                ["role" => "assistant", "content" => ["Answer" => "Fine"], "date" => "2026-01-01T10:00:02.0000000Z", "usage" => $usage],
            ],
            "LinkedConversations" => [],
            "TotalUsage" => $usage,
            "OpenActionCalls" => new \stdClass(),
            "LastMessageAt" => "2026-01-01T10:00:02.0000000Z",
            "CreatedAt" => "2026-01-01T10:00:00.0000000Z",
            "Expires" => null,
            "RemainingToolIterations" => 16,
            "SubConversationIds" => [],
            DocumentsMetadata::KEY => [DocumentsMetadata::COLLECTION => DocumentsCollections::AI_AGENT_CONVERSATION_COLLECTION],
        ];

        $store->getRequestExecutor()->execute(new PutDocumentCommand($conversationId, null, $conversation));
    }

    public function testGetConversationMessagesOptionsAreValidated(): void
    {
        $options = new GetConversationMessagesOptions("Conversations/1");
        $options->setBefore(new \DateTime());
        $options->setAfter(new \DateTime());

        $this->expectException(IllegalArgumentException::class);
        $this->expectExceptionMessage("Before and After cannot both be specified.");
        $options->validate();
    }
}
