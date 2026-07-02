import './page/micha-bot-protection-index';
import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Module.register('micha-bot-protection', {
    type: 'plugin',
    name: 'micha-bot-protection',
    title: 'michaBotProtection.general.title',
    description: 'michaBotProtection.general.description',
    color: '#0e5f9b',
    icon: 'regular-shield',

    snippets: {
        'de-DE': deDE,
        'en-GB': enGB,
    },

    routes: {
        index: {
            component: 'micha-bot-protection-index',
            path: 'index',
            meta: {
                parentPath: 'sw.settings.index',
            },
        },
    },

    settingsItem: [
        {
            group: 'plugins',
            to: 'micha.bot.protection.index',
            icon: 'regular-shield',
            name: 'micha-bot-protection',
            label: 'michaBotProtection.general.title',
        },
    ],
});
