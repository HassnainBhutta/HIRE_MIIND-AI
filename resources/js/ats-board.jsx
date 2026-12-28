import React from 'react';
import { createRoot } from 'react-dom/client';
import AtsBoard from './components/AtsBoard.jsx';

const container = document.getElementById('ats-board-root');

if (container) {
    const config = {
        jobId: Number(container.dataset.jobId),
        jobTitle: container.dataset.jobTitle || '',
        minMatchScore: Number(container.dataset.minMatchScore || 70),
        applicationsUrl: container.dataset.applicationsUrl,
        stageUrlTemplate: container.dataset.stageUrlTemplate,
        notesUrlTemplate: container.dataset.notesUrlTemplate,
        analysisUrlTemplate: container.dataset.analysisUrlTemplate,
        reanalyzeUrlTemplate: container.dataset.reanalyzeUrlTemplate,
        exportUrl: container.dataset.exportUrl,
        csrfToken:
            container.dataset.csrfToken ||
            document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
            '',
    };

    createRoot(container).render(
        <React.StrictMode>
            <AtsBoard {...config} />
        </React.StrictMode>
    );
}
