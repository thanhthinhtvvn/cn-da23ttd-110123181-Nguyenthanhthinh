(() => {
    const messages = {
        vi: {
            choose: 'Chọn TikTok trong bảng chia sẻ để tiếp tục.',
            copied: 'Đã sao chép liên kết. Hãy mở TikTok và dán để chia sẻ.',
            prompt: 'Hãy sao chép liên kết này để chia sẻ trên TikTok:'
        },
        en: {
            choose: 'Choose TikTok in the share sheet to continue.',
            copied: 'Link copied. Open TikTok and paste it to share.',
            prompt: 'Copy this link to share it on TikTok:'
        },
        km: {
            choose: 'ជ្រើសរើស TikTok នៅក្នុងផ្ទាំងចែករំលែក ដើម្បីបន្ត។',
            copied: 'បានចម្លងតំណ។ សូមបើក TikTok ហើយបិទភ្ជាប់ដើម្បីចែករំលែក។',
            prompt: 'សូមចម្លងតំណនេះ ដើម្បីចែករំលែកនៅលើ TikTok៖'
        }
    };

    const getMessages = () => {
        const language = document.documentElement.lang.toLowerCase();
        return messages[language.startsWith('km') ? 'km' : language.startsWith('en') ? 'en' : 'vi'];
    };

    const setStatus = (element, text) => {
        if (element) element.textContent = text;
    };

    document.addEventListener('click', async event => {
        const button = event.target.closest('[data-tiktok-share]');
        if (!button) return;

        const shareActions = button.closest('[data-artifact-share-actions]');
        const status = shareActions?.querySelector('[data-tiktok-share-status]');
        const url = button.dataset.shareUrl;
        const title = button.dataset.shareTitle;
        if (!url || !title) {
            console.error('TikTok share is missing its title or URL.');
            return;
        }

        const message = getMessages();
        button.disabled = true;
        try {
            if (typeof navigator.share === 'function') {
                setStatus(status, message.choose);
                try {
                    await navigator.share({ title, text: title, url });
                    return;
                } catch (error) {
                    if (error.name === 'AbortError') {
                        setStatus(status, '');
                        return;
                    }
                    console.error('Native sharing failed:', error);
                }
            }

            try {
                await navigator.clipboard.writeText(url);
                setStatus(status, message.copied);
            } catch (error) {
                console.error('Could not copy the artifact link:', error);
                window.prompt(message.prompt, url);
                setStatus(status, message.prompt);
            }
        } finally {
            button.disabled = false;
        }
    });
})();
