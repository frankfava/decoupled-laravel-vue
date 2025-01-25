import '../css/style.css'

import { createApp } from 'vue'
import router from '@/js/router';
import App from '@/components/App.vue'

// Include Axios


// Create Vue App
const app = createApp(App)
    // Router
    .use(router)

// Finally Mount
if (document.getElementById('app')) { app.mount('#app'); }