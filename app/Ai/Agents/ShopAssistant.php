<?php

namespace App\Ai\Agents;

use App\Ai\Tools\FindProducts;
use App\Ai\Tools\ProductDetails;
use App\Ai\Tools\ReadPage;
use App\Ai\Tools\SearchPages;
use App\Ai\Tools\ShippingCost;
use App\Models\User;
use App\Support\Chatbot\ChatbotSettings;
use App\Support\Chatbot\ShopFacts;
use App\Support\ShippingCalculator;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Attributes\MaxTokens;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Promptable;

/** The storefront chat assistant: answers visitors' questions about products, shipping and the shop from public data only. */
#[MaxSteps(10)]
#[MaxTokens(8000)]
#[Temperature(0.3)]
#[Timeout(30)]
class ShopAssistant implements Agent, HasTools
{
    use Promptable;

    /**
     * @param  string|null  $language  of the visitor's latest message, when it is clear (VisitorLanguage)
     * @param  User|null  $customer  signed in: only decides which prices the tools show, as on the product pages
     */
    public function __construct(private ?string $language = null, private ?User $customer = null) {}

    public function instructions(): string
    {
        return ShopFacts::instructions().($this->language ? "\n\nThe visitor's latest message is in {$this->language}: answer in {$this->language}." : '');
    }

    /** @return array<string, string> provider name => model, in the order they are tried */
    public function provider(): array
    {
        return ChatbotSettings::models();
    }

    public function tools(): iterable
    {
        return [
            new FindProducts($this->customer), new ProductDetails($this->customer), new SearchPages, new ReadPage,
            ...(ShippingCalculator::enabled() ? [new ShippingCost] : []),
        ];
    }
}
