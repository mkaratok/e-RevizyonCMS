/**
 * CMS Client JS Utilities
 */
document.addEventListener('DOMContentLoaded', () => {
    // Automatically handle click on any obfuscated emails that use data-enc
    document.querySelectorAll('.cms-obfuscated-email[data-enc]').forEach(el => {
        el.addEventListener('click', () => {
            const hex = el.getAttribute('data-enc');
            if (hex) {
                let email = '';
                for (let i = 0; i < hex.length; i += 2) {
                    email += String.fromCharCode(parseInt(hex.substr(i, 2), 16));
                }
                window.location.href = 'mailto:' + email;
            }
        });
    });

    console.log('[CMS Theme] Loaded successfully in Dual-Engine / Monolithic mode.');
});
