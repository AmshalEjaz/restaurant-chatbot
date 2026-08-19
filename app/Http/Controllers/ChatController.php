<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use thiagoalessio\TesseractOCR\TesseractOCR;

class ChatController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | CHAT PAGE
    |--------------------------------------------------------------------------
    */

    public function index()
    {
        // Start a completely new conversation
        session()->forget([
            'chat_history',
            'customer_info',
            'order_info',
        ]);

        return view('chat');
    }


    /*
    |--------------------------------------------------------------------------
    | MAIN CHAT
    |--------------------------------------------------------------------------
    */

    public function chat(Request $request)
    {
        $request->validate([
            'message' => 'required|string',
        ]);

        $userMessage = trim($request->message);

        /*
        |--------------------------------------------------------------------------
        | 1. LOAD MENU
        |--------------------------------------------------------------------------
        */

        $menuText = $this->getMenu();


        /*
        |--------------------------------------------------------------------------
        | 2. LOAD CUSTOMER INFORMATION
        |--------------------------------------------------------------------------
        |
        | Laravel is the source of truth.
        |
        | Nothing here is hard-coded for a specific customer.
        |
        */

        $customerInfo = session('customer_info', [
            'name'           => null,
            'phone'          => null,
            'area'           => null,
            'address'        => null,
            'delivery'       => null,
            'payment_method' => null,
        ]);


        /*
        |--------------------------------------------------------------------------
        | 3. LOAD ORDER INFORMATION
        |--------------------------------------------------------------------------
        */

        $orderInfo = session('order_info', [
            'items' => [],
        ]);


        /*
        |--------------------------------------------------------------------------
        | 4. NORMALIZE MESSAGE
        |--------------------------------------------------------------------------
        */

        $normalized = strtolower(
            preg_replace('/\s+/', ' ', $userMessage)
        );


        /*
        |--------------------------------------------------------------------------
        | 5. GREETING
        |--------------------------------------------------------------------------
        |
        | Do NOT send greetings to Ollama.
        |
        */

        if ($this->isGreeting($userMessage)) {

            $reply = $this->getGreetingReply($userMessage);

            return response()->json([
                'reply' => $reply,
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | 6. EXTRACT CUSTOMER INFORMATION
        |--------------------------------------------------------------------------
        |
        | This is dynamic.
        |
        | Example:
        |
        | "deliver on Kashmir Plaza"
        |
        | becomes:
        |
        | area = Kashmir Plaza
        | delivery = true
        |
        | No area is hard-coded anywhere.
        |
        */

        $this->extractCustomerInformation(
            $userMessage,
            $customerInfo
        );


        /*
        |--------------------------------------------------------------------------
        | 7. SAVE CUSTOMER INFORMATION IMMEDIATELY
        |--------------------------------------------------------------------------
        */

        session([
            'customer_info' => $customerInfo,
            'order_info'    => $orderInfo,
        ]);


        /*
        |--------------------------------------------------------------------------
        | 8. DIRECT CUSTOMER MEMORY QUESTIONS
        |--------------------------------------------------------------------------
        |
        | These do NOT need Ollama.
        |
        | Laravel already knows the answer.
        |
        */

        $memoryReply = $this->handleCustomerMemoryQuestion(
            $userMessage,
            $customerInfo
        );

        if ($memoryReply !== null) {

            return response()->json([
                'reply' => $memoryReply,
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | 9. DIRECT DELIVERY CHARGE
        |--------------------------------------------------------------------------
        |
        | Delivery charge is fixed restaurant information.
        |
        */

        if (
            preg_match(
                '/\b(delivery charge|delivery fee|delivery cost|delivery price)\b/i',
                $userMessage
            )
            ||
            preg_match(
                '/\bhow much\b.*\bdelivery\b/i',
                $userMessage
            )
        ) {

            return response()->json([
                'reply' => 'The delivery charge is Rs. 200.',
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | 10. BUILD CUSTOMER INFORMATION FOR AI
        |--------------------------------------------------------------------------
        */

        $customerInformationText = $this->formatCustomerInfo(
            $customerInfo
        );


        /*
        |--------------------------------------------------------------------------
        | 11. BUILD ORDER INFORMATION FOR AI
        |--------------------------------------------------------------------------
        */

        $orderInformationText = $this->formatOrderInfo(
            $orderInfo
        );


        /*
        |--------------------------------------------------------------------------
        | 12. SYSTEM PROMPT
        |--------------------------------------------------------------------------
        */

        $systemPrompt = <<<PROMPT
            You are the AI customer assistant for The Crust Pizza.

            Your job is to understand the customer's message and respond naturally.

            IMPORTANT ARCHITECTURE:

            Laravel is the source of truth.

            Laravel stores customer information and order information.

            You MUST NOT invent information.

            You MUST NOT guess information.

            You MUST NOT assume information.

            You MUST NOT create information that is not provided.

            Use ONLY information available in:

            - Restaurant Information
            - Restaurant Menu
            - Customer Information
            - Order Information
            - Conversation History

            CUSTOMER MEMORY:

            The CUSTOMER INFORMATION section contains information already provided by
            the customer during this conversation.

            Treat that information as factual.

            If a customer asks about their own information, use the stored information.

            For example:

            Customer Information:
            Area: customer's delivery area.

            Customer:
            What is my area?

            Correct response:
            Your delivery area is [customer's delivery area, if customer provide].

            NEVER say that the information is unknown if it already exists in
            CUSTOMER INFORMATION.

            NEVER ask the customer to repeat information that already exists.

            CUSTOMER INFORMATION IS DYNAMIC.

            The area, name, phone, address, delivery choice and payment method may be
            different for every customer.

            Never assume a specific area.

            Never assume a specific name.

            Never assume a specific address.

            Never assume a specific phone number.

            LANGUAGE:

            Reply naturally in the same language style used by the customer.

            If the customer writes in English:
            Reply in English.

            If the customer writes in Roman Urdu:
            Reply in Roman Urdu.

            If the customer writes in Urdu:
            Reply in Urdu.

            If the customer mixes English and Roman Urdu:
            Reply naturally in the same mixed style.

            Do not force English.

            Do not translate the customer's language unless necessary.

            MENU:

            The restaurant menu below is the ONLY source of menu information.

            When the customer asks about menu items, use the menu.

            If the customer asks for ALL items in a category, search the complete menu
            and provide all matching items.

            Do not invent menu items.

            Do not invent prices.

            Do not invent ingredients.

            Do not invent sizes.

            Do not invent deals.

            Do not invent options.

            If information is not present in the menu, say that the information is
            not available.

            PRICES:

            Never guess a price.

            Never invent a price.

            Never perform unreliable mental arithmetic.

            Use exact menu prices.

            If Laravel has already provided an exact order total, use that total.

            Do not change Laravel's calculated values.

            DELIVERY:

            The restaurant delivery charge is Rs. 200.

            The customer's delivery area is stored dynamically in CUSTOMER INFORMATION.

            If an area exists there, use that exact area.

            Do not replace it with another area.

            Do not invent delivery areas.

            Do not assume an area is deliverable unless that information is available.

            ORDER MEMORY:

            Use ORDER INFORMATION and CUSTOMER INFORMATION.

            Do not ask the customer for information that is already available.

            Be concise.

            Answer the customer's actual question.

            Do not add unrelated information.

            RESTAURANT INFORMATION:

            Restaurant:
            The Crust Pizza

            Branch:
            Gujrat Branch

            Address:
            Nazim Centre, Near Ramtalai Chowk, GT Road, Gujrat

            Phone:
            (053) 111 000 567

            Opening:
            11:00 AM

            Closing:
            11:00 PM

            Delivery charge:
            Rs. 200

            CUSTOMER INFORMATION:

            {$customerInformationText}

            ORDER INFORMATION:

            {$orderInformationText}

            RESTAURANT MENU:

            {$menuText}

            FINAL RULE:

            Never invent.

            Never guess.

            Never overwrite customer information with assumptions.

            Use the customer's stored information when answering questions about the
            customer.

            PROMPT;


        /*
        |--------------------------------------------------------------------------
        | 13. LOAD CONVERSATION HISTORY
        |--------------------------------------------------------------------------
        */

        $history = session('chat_history', []);


        /*
        |--------------------------------------------------------------------------
        | 14. ALWAYS KEEP FRESH SYSTEM PROMPT
        |--------------------------------------------------------------------------
        */

        if (empty($history)) {

            $history[] = [
                'role'    => 'system',
                'content' => $systemPrompt,
            ];
        } else {

            $history[0] = [
                'role'    => 'system',
                'content' => $systemPrompt,
            ];
        }


        /*
        |--------------------------------------------------------------------------
        | 15. ADD CURRENT USER MESSAGE
        |--------------------------------------------------------------------------
        */

        $history[] = [
            'role'    => 'user',
            'content' => $userMessage,
        ];


        /*
        |--------------------------------------------------------------------------
        | 16. LIMIT HISTORY
        |--------------------------------------------------------------------------
        |
        | Small model ke liye history choti rakhna better hai.
        |
        */

        $maxMessages = 10;

        if (count($history) > $maxMessages) {

            $system = $history[0];

            $recent = array_slice(
                $history,
                - ($maxMessages - 1)
            );

            $history = array_merge(
                [$system],
                $recent
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 17. SEND TO OLLAMA
        |--------------------------------------------------------------------------
        */

        try {

            $response = Http::timeout(90)->post(
                'http://localhost:11434/api/chat',
                [
                    'model' => 'qwen2.5:3b-instruct',

                    'messages' => $history,

                    'stream' => false,

                    'think' => false,

                    'options' => [
                        'temperature' => 0.1,
                        'top_p'       => 0.2,
                        'num_ctx'     => 4096,
                    ],
                ]
            );
        } catch (\Exception $e) {

            return response()->json([
                'error' => 'The AI assistant is currently unavailable.',
            ], 500);
        }


        /*
        |--------------------------------------------------------------------------
        | 18. OLLAMA ERROR
        |--------------------------------------------------------------------------
        */

        if ($response->failed()) {

            return response()->json([
                'error' => 'Ollama is not responding.',
            ], 500);
        }


        /*
        |--------------------------------------------------------------------------
        | 19. GET AI RESPONSE
        |--------------------------------------------------------------------------
        */

        $reply = $response->json('message.content');


        if (!$reply) {

            return response()->json([
                'error' => 'The AI returned an empty response.',
            ], 500);
        }


        /*
        |--------------------------------------------------------------------------
        | 20. SAVE ASSISTANT RESPONSE
        |--------------------------------------------------------------------------
        */

        $history[] = [
            'role'    => 'assistant',
            'content' => $reply,
        ];


        /*
        |--------------------------------------------------------------------------
        | 21. SAVE EVERYTHING
        |--------------------------------------------------------------------------
        */

        session([
            'chat_history' => $history,
            'customer_info' => $customerInfo,
            'order_info'    => $orderInfo,
        ]);


        /*
        |--------------------------------------------------------------------------
        | 22. RETURN RESPONSE
        |--------------------------------------------------------------------------
        */

        return response()->json([
            'reply' => trim($reply),
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | GREETING DETECTOR
    |--------------------------------------------------------------------------
    */

    private function isGreeting(string $message): bool
    {
        $message = trim($message);

        return preg_match(
            '/^(aoa|a\.o\.a|a\s*o\s*a|assalamualaikum|assalam o alaikum|assalam alaikum|asalamualaikum|asalam o alaikum)[!.,\s]*$/iu',
            $message
        ) === 1;
    }


    /*
    |--------------------------------------------------------------------------
    | GREETING RESPONSE
    |--------------------------------------------------------------------------
    */

    private function getGreetingReply(string $message): string
    {
        /*
        |--------------------------------------------------------------------------
        | Roman Urdu / AOA style
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/^(aoa|a\.o\.a|a\s*o\s*a)$/iu',
                trim($message)
            )
        ) {
            return 'Wa Alaikum Salam! How can I help you?';
        }

        /*
        |--------------------------------------------------------------------------
        | Standard greeting
        |--------------------------------------------------------------------------
        */

        return 'Wa Alaikum Salam! How can I help you?';
    }


    /*
    |--------------------------------------------------------------------------
    | CUSTOMER MEMORY QUESTIONS
    |--------------------------------------------------------------------------
    |
    | Laravel answers these directly.
    |
    */

    private function handleCustomerMemoryQuestion(
        string $message,
        array $customerInfo
    ): ?string {

        $messageLower = strtolower(trim($message));


        /*
        |--------------------------------------------------------------------------
        | AREA
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/\b(what is|what\'s|whats|where is|which is)\b.*\bmy\b.*\b(area|location)\b/i',
                $message
            )
            ||
            preg_match(
                '/\bmy\s+(area|location)\b/i',
                $message
            )
        ) {

            if (!empty($customerInfo['area'])) {

                return 'Your delivery area is ' .
                    $customerInfo['area'] .
                    '.';
            }

            return 'You have not provided a delivery area yet.';
        }


        /*
        |--------------------------------------------------------------------------
        | NAME
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/\bwhat is my name\b/i',
                $message
            )
            ||
            preg_match(
                '/\bwhat\'s my name\b/i',
                $message
            )
        ) {

            if (!empty($customerInfo['name'])) {

                return 'Your name is ' .
                    $customerInfo['name'] .
                    '.';
            }

            return 'You have not provided your name yet.';
        }


        /*
        |--------------------------------------------------------------------------
        | PHONE
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/\bwhat is my phone\b/i',
                $message
            )
            ||
            preg_match(
                '/\bwhat is my phone number\b/i',
                $message
            )
            ||
            preg_match(
                '/\bwhat\'s my phone number\b/i',
                $message
            )
        ) {

            if (!empty($customerInfo['phone'])) {

                return 'Your phone number is ' .
                    $customerInfo['phone'] .
                    '.';
            }

            return 'You have not provided your phone number yet.';
        }


        /*
        |--------------------------------------------------------------------------
        | ADDRESS
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/\bwhat is my address\b/i',
                $message
            )
            ||
            preg_match(
                '/\bwhat\'s my address\b/i',
                $message
            )
        ) {

            if (!empty($customerInfo['address'])) {

                return 'Your delivery address is ' .
                    $customerInfo['address'] .
                    '.';
            }

            return 'You have not provided your delivery address yet.';
        }


        /*
        |--------------------------------------------------------------------------
        | DELIVERY / PICKUP
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/\bam i getting delivery\b/i',
                $message
            )
            ||
            preg_match(
                '/\bis it delivery\b/i',
                $message
            )
            ||
            preg_match(
                '/\bdelivery or pickup\b/i',
                $message
            )
        ) {

            if ($customerInfo['delivery'] === true) {
                return 'Your order is set for delivery.';
            }

            if ($customerInfo['delivery'] === false) {
                return 'Your order is set for pickup.';
            }

            return 'You have not selected delivery or pickup yet.';
        }


        /*
        |--------------------------------------------------------------------------
        | PAYMENT METHOD
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/\bwhat is my payment method\b/i',
                $message
            )
            ||
            preg_match(
                '/\bhow am i paying\b/i',
                $message
            )
        ) {

            if (!empty($customerInfo['payment_method'])) {

                return 'Your payment method is ' .
                    $customerInfo['payment_method'] .
                    '.';
            }

            return 'You have not provided a payment method yet.';
        }


        return null;
    }


    /*
    |--------------------------------------------------------------------------
    | LOAD MENU
    |--------------------------------------------------------------------------
    */

    private function getMenu(): string
    {
        $menuFile = storage_path('app/menu.txt');


        /*
        |--------------------------------------------------------------------------
        | USE EXISTING OCR TEXT
        |--------------------------------------------------------------------------
        */

        if (
            file_exists($menuFile) &&
            filesize($menuFile) > 0
        ) {

            return file_get_contents($menuFile);
        }


        /*
        |--------------------------------------------------------------------------
        | OCR MENU IMAGES
        |--------------------------------------------------------------------------
        */

        $menuPath = public_path('menu');

        $images = glob(
            $menuPath . '/*.{jpg,jpeg,png}',
            GLOB_BRACE
        );

        $menuText = '';


        foreach ($images as $image) {

            try {

                $text = (new TesseractOCR($image))
                    ->lang('eng')
                    ->psm(6)
                    ->run();

                $fileName = basename($image);

                $menuText .= "\n\n";
                $menuText .= "===== MENU PAGE: {$fileName} =====\n";
                $menuText .= $text;
            } catch (\Exception $e) {

                continue;
            }
        }


        /*
        |--------------------------------------------------------------------------
        | SAVE OCR RESULT
        |--------------------------------------------------------------------------
        */

        if (!empty($menuText)) {

            file_put_contents(
                $menuFile,
                $menuText
            );
        }


        return $menuText;
    }


    /*
    |--------------------------------------------------------------------------
    | EXTRACT CUSTOMER INFORMATION
    |--------------------------------------------------------------------------
    |
    | IMPORTANT:
    |
    | NO CUSTOMER AREA IS HARD-CODED.
    |
    |--------------------------------------------------------------------------
    */

    private function extractCustomerInformation(
        string $message,
        array &$customerInfo
    ): void {


        /*
        |--------------------------------------------------------------------------
        | PHONE NUMBER
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/(?:\+92|0092|0)?3[0-9]{9}\b/',
                $message,
                $matches
            )
        ) {

            $customerInfo['phone'] = trim($matches[0]);
        }


        /*
        |--------------------------------------------------------------------------
        | NAME
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/\b(?:my name is|name is|i am|i\'m)\s+(.+?)(?:[,.!?]|$)/iu',
                $message,
                $matches
            )
        ) {

            $name = trim($matches[1]);

            $name = preg_replace(
                '/\b(?:and|my phone|phone number|phone|area|location|address)\b.*$/iu',
                '',
                $name
            );

            $name = trim($name);

            if ($name !== '') {

                $customerInfo['name'] = $name;
            }
        }


        /*
        |--------------------------------------------------------------------------
        | ADDRESS
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/\b(?:my address is|address is|my address:)\s*(.+)$/iu',
                $message,
                $matches
            )
        ) {

            $address = trim($matches[1]);

            $address = preg_replace(
                '/[?.!,]+$/',
                '',
                $address
            );

            if ($address !== '') {

                $customerInfo['address'] = $address;
            }
        }


        /*
        |--------------------------------------------------------------------------
        | AREA - EXPLICIT
        |--------------------------------------------------------------------------
        |
        | Examples:
        |
        | my area is Kashmir Plaza
        | area is Model Town
        | my location is Lahore
        | location is Kashmir Plaza
        |
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/\b(?:my area is|area is|my location is|location is)\s*(.+)$/iu',
                $message,
                $matches
            )
        ) {

            $area = trim($matches[1]);

            $area = preg_replace(
                '/[?.!,]+$/',
                '',
                $area
            );

            if ($area !== '') {

                $customerInfo['area'] = $area;
            }
        }


        /*
        |--------------------------------------------------------------------------
        | AREA - DELIVERY PHRASES
        |--------------------------------------------------------------------------
        |
        | Examples:
        |
        | deliver on Kashmir Plaza
        | deliver to Kashmir Plaza
        | delivery to Kashmir Plaza
        | delivery on Kashmir Plaza
        | deliver at Kashmir Plaza
        |
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/\b(?:deliver|delivery)\s+(?:on|to|at)\s+(.+?)(?:[?.!,]+)?$/iu',
                $message,
                $matches
            )
        ) {

            $area = trim($matches[1]);

            $area = preg_replace(
                '/[?.!,]+$/',
                '',
                $area
            );

            if ($area !== '') {

                $customerInfo['area'] = $area;
                $customerInfo['delivery'] = true;
            }
        }


        /*
        |--------------------------------------------------------------------------
        | AREA - "I WANT DELIVERY TO..."
        |--------------------------------------------------------------------------
        |
        | Examples:
        |
        | I want delivery to Kashmir Plaza
        | send it to Model Town
        |
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/\b(?:i want|i need|send it|send my order|deliver my order)\b.*?\b(?:delivery|deliver|send)\b.*?\b(?:to|on|at)\s+(.+?)(?:[?.!,]+)?$/iu',
                $message,
                $matches
            )
        ) {

            $area = trim($matches[1]);

            $area = preg_replace(
                '/[?.!,]+$/',
                '',
                $area
            );

            if ($area !== '') {

                $customerInfo['area'] = $area;
                $customerInfo['delivery'] = true;
            }
        }


        /*
        |--------------------------------------------------------------------------
        | DELIVERY
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/\b(delivery|deliver|delivered)\b/i',
                $message
            )
        ) {

            $customerInfo['delivery'] = true;
        }


        /*
        |--------------------------------------------------------------------------
        | PICKUP
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/\b(pickup|pick up|collect|collection)\b/i',
                $message
            )
        ) {

            $customerInfo['delivery'] = false;
        }


        /*
        |--------------------------------------------------------------------------
        | PAYMENT METHOD
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/\b(cash|cash payment|pay cash)\b/i',
                $message
            )
        ) {

            $customerInfo['payment_method'] = 'Cash';
        }
    }


    /*
    |--------------------------------------------------------------------------
    | FORMAT CUSTOMER INFORMATION
    |--------------------------------------------------------------------------
    */

    private function formatCustomerInfo(
        array $customerInfo
    ): string {

        return
            "Name: " . ($customerInfo['name'] ?? 'Not provided') . "\n" .
            "Phone: " . ($customerInfo['phone'] ?? 'Not provided') . "\n" .
            "Area: " . ($customerInfo['area'] ?? 'Not provided') . "\n" .
            "Address: " . ($customerInfo['address'] ?? 'Not provided') . "\n" .
            "Delivery: " . $this->formatDeliveryValue(
                $customerInfo['delivery'] ?? null
            ) . "\n" .
            "Payment method: " .
            ($customerInfo['payment_method'] ?? 'Not provided');
    }


    /*
    |--------------------------------------------------------------------------
    | FORMAT DELIVERY VALUE
    |--------------------------------------------------------------------------
    */

    private function formatDeliveryValue($value): string
    {
        if ($value === true) {
            return 'Yes';
        }

        if ($value === false) {
            return 'No - Pickup';
        }

        return 'Not selected';
    }


    /*
    |--------------------------------------------------------------------------
    | FORMAT ORDER INFORMATION
    |--------------------------------------------------------------------------
    */

    private function formatOrderInfo(
        array $orderInfo
    ): string {

        if (
            empty($orderInfo['items']) ||
            !is_array($orderInfo['items'])
        ) {

            return 'No confirmed order items yet.';
        }


        $output = '';


        foreach (
            $orderInfo['items']
            as $index => $item
        ) {

            $output .= "\nItem " .
                ($index + 1) .
                ":\n";


            if (isset($item['name'])) {

                $output .=
                    "Name: " .
                    $item['name'] .
                    "\n";
            }


            if (isset($item['quantity'])) {

                $output .=
                    "Quantity: " .
                    $item['quantity'] .
                    "\n";
            }


            if (isset($item['price'])) {

                $output .=
                    "Price: " .
                    $item['price'] .
                    "\n";
            }


            if (isset($item['option'])) {

                $output .=
                    "Option: " .
                    $item['option'] .
                    "\n";
            }
        }


        return $output;
    }
}
