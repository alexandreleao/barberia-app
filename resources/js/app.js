import { createApp } from 'vue';

import { Quasar } from 'quasar';
import quasarLang from 'quasar/lang/pt-BR';

import 'quasar/src/css/index.sass';
import '@quasar/extras/material-icons/material-icons.css';

import App from './App.vue';

const app = createApp(App);

app.use(Quasar, {
    lang: quasarLang,
    config: {
        brand: {
            primary: '#c49a55',
            secondary: '#252525',
            accent: '#d8b477',
            dark: '#171717',
        },
    },
});

app.mount('#app');
