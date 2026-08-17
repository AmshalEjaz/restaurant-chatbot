@extends('header')

@section('body')

<div class="restaurant-app">

    <!-- Header -->
    <header class="chat-header">

        <div class="restaurant-info">

            <div class="restaurant-logo">
                🍔
            </div>

            <div class="restaurant-details">

                <h2>Restaurant AI</h2>

                <div class="online-status">
                    <span class="status-dot"></span>
                    AI Assistant • Online
                </div>

            </div>

        </div>

        <button class="header-button" type="button">
            ⋮
        </button>

    </header>


    <!-- Chat Area -->
    <main id="messages" class="messages-container">

        <!-- Welcome -->
        <div class="welcome-section">

            <div class="welcome-icon">
                🍽️
            </div>

            <h1>Welcome! 👋</h1>

            <p>
                I'm your restaurant AI assistant.
                Ask me anything about our menu.
            </p>

            <div class="quick-questions">

                <button
                    type="button"
                    onclick="quickMessage('What do you recommend?')"
                >
                    ⭐ What do you recommend?
                </button>

                <button
                    type="button"
                    onclick="quickMessage('What burgers do you have?')"
                >
                    🍔 Show me burgers
                </button>

                <button
                    type="button"
                    onclick="quickMessage('What is the cheapest item?')"
                >
                    💰 Cheapest item
                </button>

            </div>

        </div>

    </main>


    <!-- Input -->
    <footer class="input-wrapper">

        <div class="input-area">

            <input
                type="text"
                id="message"
                placeholder="Ask anything about our menu..."
                autocomplete="off"
            >

            <button
                id="sendButton"
                class="send-button"
                onclick="sendMessage()"
                type="button"
            >

                <svg
                    width="20"
                    height="20"
                    viewBox="0 0 24 24"
                    fill="none"
                >

                    <path
                        d="M22 2L11 13"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />

                    <path
                        d="M22 2L15 22L11 13L2 9L22 2Z"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />

                </svg>

            </button>

        </div>

        <div class="input-hint">
            AI answers are based on the restaurant menu
        </div>

    </footer>

</div>


<script>

function quickMessage(message) {

    const input = document.getElementById('message');

    input.value = message;

    sendMessage();

}

</script>

@endsection