const messageInput = document.getElementById('message');
const messages = document.getElementById('messages');
const sendButton = document.getElementById('sendButton');


function addMessage(text, type) {

    const div = document.createElement('div');

    div.className = 'message ' + type;

    div.innerText = text;

    messages.appendChild(div);

    messages.scrollTop = messages.scrollHeight;
}


/*
|--------------------------------------------------------------------------
| AI Typing Indicator
|--------------------------------------------------------------------------
*/

function showTyping() {

    removeTyping();

    const div = document.createElement('div');

    div.id = 'typing-indicator';

    div.className = 'message bot typing-message';

    div.innerHTML = `
        <div class="typing-content">
            <span class="ai-icon">🤖</span>

            <span>is thinking</span>

            <span class="typing-dots">
                <span></span>
                <span></span>
                <span></span>
            </span>
        </div>
    `;

    messages.appendChild(div);

    messages.scrollTop = messages.scrollHeight;
}


function removeTyping() {

    const typing = document.getElementById('typing-indicator');

    if (typing) {
        typing.remove();
    }
}


/*
|--------------------------------------------------------------------------
| Send Message
|--------------------------------------------------------------------------
*/

async function sendMessage() {

    const message = messageInput.value.trim();

    if (!message) {
        return;
    }


    // Show customer's message
    addMessage(message, 'user');

    messageInput.value = '';


    // Disable input while AI is working
    sendButton.disabled = true;

    messageInput.disabled = true;

    sendButton.innerText = '...';


    // Show AI thinking on LEFT side
    showTyping();


    try {

        const response = await fetch('/chat', {

            method: 'POST',

            headers: {

                'Content-Type': 'application/json',

                'X-CSRF-TOKEN': document
                    .querySelector('meta[name="csrf-token"]')
                    .getAttribute('content')

            },

            body: JSON.stringify({
                message: message
            })

        });


        const data = await response.json();


        // Remove "AI is thinking..."
        removeTyping();


        if (data.reply) {

            addMessage(data.reply, 'bot');

        } else {

            addMessage(
                data.error || 'Something went wrong.',
                'bot'
            );

        }


    } catch (error) {

        removeTyping();

        console.error('CHAT ERROR:', error);

        addMessage(
            'Error: ' + error.message,
            'bot'
        );
    }


    // Enable input again
    sendButton.disabled = false;

    messageInput.disabled = false;

    sendButton.innerText = '➤';

    messageInput.focus();

}


/*
|--------------------------------------------------------------------------
| Enter Key
|--------------------------------------------------------------------------
*/

messageInput.addEventListener('keypress', function(event) {

    if (event.key === 'Enter') {

        event.preventDefault();

        sendMessage();

    }

});