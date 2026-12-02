import MailerLiteConnector from './components/MailerLiteConnector.vue';

Statamic.booting(() => {
    Statamic.$components.register('mailerlite-connector', MailerLiteConnector);
});
