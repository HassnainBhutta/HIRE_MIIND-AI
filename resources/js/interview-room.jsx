import React from 'react';
import { createRoot } from 'react-dom/client';
import InterviewRoom from './components/InterviewRoom.jsx';

const container = document.getElementById('interview-room-root');

if (container) {
    const config = {
        stateUrl: container.dataset.stateUrl,
        startUrl: container.dataset.startUrl,
        messageUrl: container.dataset.messageUrl,
        tabSwitchUrl: container.dataset.tabSwitchUrl,
        jobsUrl: container.dataset.jobsUrl,
        logoUrl: container.dataset.logoUrl || '/images/logo.png',
        csrfToken:
            container.dataset.csrfToken ||
            document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
            '',
    };

    createRoot(container).render(
        <React.StrictMode>
            <InterviewRoom {...config} />
        </React.StrictMode>
    );
}
