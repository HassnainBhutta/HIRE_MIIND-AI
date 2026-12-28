import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';

const STAGES = [
    { key: 'applied', label: 'Applied', badge: 'text-bg-primary', accent: '#4f46e5' },
    { key: 'shortlisted', label: 'Shortlisted', badge: 'text-bg-info', accent: '#0284c7' },
    { key: 'interview_pending', label: 'Interview Pending', badge: 'text-bg-warning', accent: '#d97706' },
    { key: 'interviewed', label: 'Interviewed', badge: 'text-bg-dark', accent: '#334155' },
    { key: 'hired', label: 'Hired', badge: 'text-bg-success', accent: '#16a34a' },
    { key: 'rejected', label: 'Rejected', badge: 'text-bg-danger', accent: '#dc2626' },
];

const SCORE_RANGES = [
    { key: 'all', label: 'All Scores' },
    { key: '80-100', label: '80–100% (Top Match)', min: 80, max: 100 },
    { key: '60-79', label: '60–79% (Strong)', min: 60, max: 79 },
    { key: '40-59', label: '40–59% (Moderate)', min: 40, max: 59 },
    { key: '0-39', label: '0–39% (Low)', min: 0, max: 39 },
    { key: 'pending', label: 'Pending AI Review' },
];

const INTERVIEW_BADGES = {
    pending: 'text-bg-warning',
    in_progress: 'text-bg-info',
    completed: 'text-bg-success',
};

function stageMeta(key) {
    return STAGES.find((s) => s.key === key) || { key, label: key, badge: 'text-bg-secondary', accent: '#64748b' };
}

function scoreBadgeClass(score, minMatchScore) {
    if (score === null || score === undefined) return 'text-bg-light border text-muted';
    if (score >= minMatchScore) return 'text-bg-success';
    if (score >= Math.max(0, minMatchScore - 15)) return 'text-bg-warning';
    return 'text-bg-secondary';
}

function scoreProgressClass(score, minMatchScore) {
    if (score === null || score === undefined) return 'bg-secondary';
    if (score >= minMatchScore) return 'bg-success';
    if (score >= Math.max(0, minMatchScore - 15)) return 'bg-warning';
    return 'bg-secondary';
}

function replaceId(template, id) {
    return template.replace('__ID__', String(id));
}

function SkillChips({ skills, variant = 'matched', limit = 3 }) {
    if (!Array.isArray(skills) || skills.length === 0) return null;
    const shown = skills.slice(0, limit);
    const extra = skills.length - shown.length;
    const cls =
        variant === 'matched'
            ? 'bg-success-subtle text-success-emphasis border border-success-subtle'
            : 'bg-danger-subtle text-danger-emphasis border border-danger-subtle';

    return (
        <div className="d-flex flex-wrap gap-1">
            {shown.map((skill) => (
                <span key={`${variant}-${skill}`} className={`badge rounded-pill fw-normal ${cls}`}>
                    <i className={`bi ${variant === 'matched' ? 'bi-check2' : 'bi-x'} me-1`} />
                    {skill}
                </span>
            ))}
            {extra > 0 && (
                <span className="badge rounded-pill text-bg-light border text-muted fw-normal">+{extra}</span>
            )}
        </div>
    );
}

function CandidateAvatar({ candidate, size = 34 }) {
    if (candidate?.avatar_url) {
        return (
            <img
                src={candidate.avatar_url}
                alt={candidate.name}
                className="rounded-circle border object-fit-cover flex-shrink-0"
                style={{ width: `${size}px`, height: `${size}px` }}
            />
        );
    }

    const initial = candidate?.initial || (candidate?.name ? candidate.name.charAt(0).toUpperCase() : 'U');
    return (
        <span
            className="rounded-circle bg-primary d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0"
            style={{ width: `${size}px`, height: `${size}px`, fontSize: `${Math.round(size * 0.42)}px`, color: '#1c120c' }}
        >
            {initial}
        </span>
    );
}

export default function AtsBoard({
    jobTitle,
    minMatchScore,
    applicationsUrl,
    stageUrlTemplate,
    notesUrlTemplate,
    analysisUrlTemplate,
    reanalyzeUrlTemplate,
    exportUrl,
    csrfToken,
}) {
    const [applications, setApplications] = useState([]);
    const [stageCounts, setStageCounts] = useState({ all: 0 });
    const [searchInput, setSearchInput] = useState('');
    const [searchQuery, setSearchQuery] = useState('');
    const [activeStage, setActiveStage] = useState('all');
    const [scoreRange, setScoreRange] = useState('all');
    const [viewMode, setViewMode] = useState('kanban');
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [updatingIds, setUpdatingIds] = useState({});
    const [toast, setToast] = useState(null);

    // Analysis modal state
    const [modalOpen, setModalOpen] = useState(false);
    const [analysisLoading, setAnalysisLoading] = useState(false);
    const [reanalyzing, setReanalyzing] = useState(false);
    const [showTranscript, setShowTranscript] = useState(false);
    const [notesInput, setNotesInput] = useState('');
    const [savingNotes, setSavingNotes] = useState(false);
    const [analysisError, setAnalysisError] = useState('');
    const [selectedAnalysis, setSelectedAnalysis] = useState(null);

    const toastTimerRef = useRef(null);

    const showToast = useCallback((message, type = 'success') => {
        if (toastTimerRef.current) clearTimeout(toastTimerRef.current);
        setToast({ message, type });
        toastTimerRef.current = setTimeout(() => setToast(null), 3500);
    }, []);

    // Debounce live search input
    useEffect(() => {
        const timer = setTimeout(() => setSearchQuery(searchInput.trim()), 250);
        return () => clearTimeout(timer);
    }, [searchInput]);

    // Fetch applications from JSON API
    const fetchApplications = useCallback(
        async (signal) => {
            setLoading(true);
            setError('');

            const params = new URLSearchParams();
            if (searchQuery) params.set('search', searchQuery);
            if (activeStage !== 'all') params.set('stage', activeStage);

            const range = SCORE_RANGES.find((r) => r.key === scoreRange);
            if (range) {
                if (range.key === 'pending') {
                    params.set('score_status', 'pending');
                } else if (range.min !== undefined) {
                    params.set('min_score', String(range.min));
                    params.set('max_score', String(range.max));
                }
            }

            try {
                const url = params.toString() ? `${applicationsUrl}?${params.toString()}` : applicationsUrl;
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                    signal,
                });

                if (!response.ok) {
                    throw new Error(`Failed to load applications (HTTP ${response.status}).`);
                }

                const payload = await response.json();
                setApplications(payload.applications || []);
                setStageCounts(payload.stage_counts || { all: 0 });
            } catch (err) {
                if (err.name === 'AbortError') return;
                setError(err.message || 'Unable to load applications right now.');
            } finally {
                setLoading(false);
            }
        },
        [applicationsUrl, searchQuery, activeStage, scoreRange]
    );

    useEffect(() => {
        const controller = new AbortController();
        fetchApplications(controller.signal);
        return () => controller.abort();
    }, [fetchApplications]);

    // Close modal on Escape key
    useEffect(() => {
        if (!modalOpen) return;
        const onKeyDown = (e) => {
            if (e.key === 'Escape') setModalOpen(false);
        };
        document.addEventListener('keydown', onKeyDown);
        return () => document.removeEventListener('keydown', onKeyDown);
    }, [modalOpen]);

    // Update stage with optimistic UI + reload-free sync
    const handleStageChange = async (applicationId, newStage) => {
        const current = applications.find((a) => a.id === applicationId);
        if (!current || current.stage === newStage) return;

        const previousApps = applications;
        const previousCounts = stageCounts;

        setUpdatingIds((prev) => ({ ...prev, [applicationId]: true }));

        // Optimistic update
        setApplications((prev) => {
            const updated = prev.map((a) => (a.id === applicationId ? { ...a, stage: newStage } : a));
            return activeStage !== 'all' ? updated.filter((a) => a.stage === activeStage) : updated;
        });

        setStageCounts((prev) => ({
            ...prev,
            [current.stage]: Math.max(0, (prev[current.stage] || 0) - 1),
            [newStage]: (prev[newStage] || 0) + 1,
        }));

        try {
            const response = await fetch(replaceId(stageUrlTemplate, applicationId), {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
                body: JSON.stringify({ stage: newStage }),
            });

            const payload = await response.json();
            if (!response.ok) {
                throw new Error(payload.message || 'Could not update application stage.');
            }

            if (payload.application) {
                setApplications((prev) => {
                    const mapped = prev.map((a) => (a.id === applicationId ? payload.application : a));
                    return activeStage !== 'all'
                        ? mapped.filter((a) => a.stage === activeStage)
                        : mapped;
                });
            }
            if (payload.stage_counts) {
                setStageCounts(payload.stage_counts);
            }
            if (selectedAnalysis && selectedAnalysis.id === applicationId) {
                setSelectedAnalysis((prev) => ({
                    ...prev,
                    stage: newStage,
                    interview: payload.application?.interview || prev.interview,
                }));
            }

            showToast(payload.message || `Moved to ${stageMeta(newStage).label}.`, 'success');
        } catch (err) {
            setApplications(previousApps);
            setStageCounts(previousCounts);
            showToast(err.message || 'Stage update failed.', 'danger');
        } finally {
            setUpdatingIds((prev) => {
                const next = { ...prev };
                delete next[applicationId];
                return next;
            });
        }
    };

    const openAnalysisModal = async (applicationId) => {
        setModalOpen(true);
        setAnalysisLoading(true);
        setShowTranscript(false);
        setAnalysisError('');
        setSelectedAnalysis(null);

        try {
            const response = await fetch(replaceId(analysisUrlTemplate, applicationId), {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!response.ok) {
                throw new Error(`Failed to fetch AI analysis (HTTP ${response.status}).`);
            }
            const data = await response.json();
            setSelectedAnalysis(data);
            setNotesInput(data.recruiter_notes || '');
        } catch (err) {
            setAnalysisError(err.message || 'Unable to load analysis details.');
        } finally {
            setAnalysisLoading(false);
        }
    };

    const handleCopyLink = async (url) => {
        try {
            await navigator.clipboard.writeText(url);
            showToast('Interview link copied to clipboard.', 'success');
        } catch {
            showToast('Could not copy link automatically.', 'warning');
        }
    };

    const handleReanalyze = async (applicationId) => {
        if (!reanalyzeUrlTemplate || reanalyzing) return;
        setReanalyzing(true);
        try {
            const response = await fetch(replaceId(reanalyzeUrlTemplate, applicationId), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
            });
            const payload = await response.json();
            if (!response.ok) {
                throw new Error(payload.message || 'Unable to re-analyze CV.');
            }
            if (payload.application) {
                setApplications((prev) =>
                    prev.map((a) => (a.id === applicationId ? payload.application : a))
                );
            }
            if (payload.stage_counts) {
                setStageCounts(payload.stage_counts);
            }
            if (payload.analysis) {
                setSelectedAnalysis(payload.analysis);
                setNotesInput(payload.analysis.recruiter_notes || '');
            }
            showToast(payload.message || 'CV re-analyzed successfully.', 'success');
        } catch (err) {
            showToast(err.message || 'Re-analysis failed.', 'danger');
        } finally {
            setReanalyzing(false);
        }
    };

    const handleSaveNotes = async (applicationId) => {
        if (!notesUrlTemplate || savingNotes) return;
        setSavingNotes(true);
        try {
            const response = await fetch(replaceId(notesUrlTemplate, applicationId), {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
                body: JSON.stringify({ recruiter_notes: notesInput }),
            });
            const payload = await response.json();
            if (!response.ok) {
                throw new Error(payload.message || 'Could not save recruiter notes.');
            }
            setSelectedAnalysis((prev) => (prev ? { ...prev, recruiter_notes: payload.recruiter_notes } : prev));
            showToast('Private recruiter notes saved.', 'success');
        } catch (err) {
            showToast(err.message || 'Failed to save notes.', 'danger');
        } finally {
            setSavingNotes(false);
        }
    };

    const summaryStats = useMemo(() => {
        const scored = applications.filter((a) => a.ai_match_score !== null && a.ai_match_score !== undefined);
        const avgScore =
            scored.length > 0
                ? Math.round(scored.reduce((sum, a) => sum + Number(a.ai_match_score), 0) / scored.length)
                : null;
        const qualified = scored.filter((a) => Number(a.ai_match_score) >= minMatchScore).length;
        const interviews = applications.filter((a) => Boolean(a.interview)).length;
        return { shown: applications.length, avgScore, qualified, interviews };
    }, [applications, minMatchScore]);

    const visibleStages = useMemo(
        () => (activeStage === 'all' ? STAGES : STAGES.filter((s) => s.key === activeStage)),
        [activeStage]
    );

    const resetFilters = () => {
        setSearchInput('');
        setSearchQuery('');
        setActiveStage('all');
        setScoreRange('all');
    };

    const renderApplicantCard = (app, compact = false) => {
        const isUpdating = Boolean(updatingIds[app.id]);
        const meta = stageMeta(app.stage);

        return (
            <div key={app.id} className="card border shadow-sm h-100">
                <div className="card-body p-3 d-flex flex-column gap-2">
                    <div className="d-flex justify-content-between align-items-start gap-2">
                        <div className="d-flex align-items-center gap-2 min-w-0">
                            <CandidateAvatar candidate={app.candidate} size={32} />
                            <div className="min-w-0">
                                <div className="fw-semibold text-dark text-truncate" title={app.candidate.name}>
                                    {app.candidate.name}
                                </div>
                                <div className="small text-muted text-truncate" title={app.candidate.email}>
                                    {app.candidate.email}
                                </div>
                            </div>
                        </div>
                        <span
                            className={`badge rounded-pill flex-shrink-0 ${scoreBadgeClass(app.ai_match_score, minMatchScore)}`}
                            title={app.ai_summary || 'AI evaluation pending'}
                        >
                            {app.ai_match_score !== null && app.ai_match_score !== undefined
                                ? `${app.ai_match_score}%`
                                : 'Pending'}
                        </span>
                    </div>

                    {app.ai_summary && !compact && (
                        <p className="small text-secondary mb-0" style={{ display: '-webkit-box', WebkitLineClamp: 2, WebkitBoxOrient: 'vertical', overflow: 'hidden' }}>
                            {app.ai_summary}
                        </p>
                    )}

                    {(app.ai_matched_skills?.length > 0 || app.ai_missing_skills?.length > 0) && (
                        <div className="d-flex flex-column gap-1">
                            <SkillChips skills={app.ai_matched_skills} variant="matched" limit={compact ? 2 : 4} />
                            <SkillChips skills={app.ai_missing_skills} variant="missing" limit={compact ? 2 : 3} />
                        </div>
                    )}

                    <div className="d-flex flex-wrap align-items-center justify-content-between gap-1 small text-muted mt-1">
                        <span>
                            <i className="bi bi-clock me-1" />
                            {app.created_at_human}
                        </span>
                        {app.interview && (
                            <div className="d-flex flex-wrap gap-1">
                                <span className={`badge rounded-pill ${INTERVIEW_BADGES[app.interview.status] || 'text-bg-secondary'} text-capitalize`}>
                                    <i className="bi bi-chat-square-text me-1" />
                                    {app.interview.status.replace('_', ' ')}
                                    {app.interview.ai_overall_score !== null && app.interview.ai_overall_score !== undefined
                                        ? ` · ${app.interview.ai_overall_score}%`
                                        : ''}
                                </span>
                                {app.interview.hiring_recommendation && (
                                    <span className={`badge rounded-pill text-bg-${app.interview.hiring_recommendation.variant}`}>
                                        <i className={`bi ${app.interview.hiring_recommendation.should_hire ? 'bi-hand-thumbs-up-fill' : 'bi-hand-thumbs-down-fill'} me-1`} />
                                        {app.interview.hiring_recommendation.label}
                                    </span>
                                )}
                            </div>
                        )}
                    </div>

                    <div className="pt-2 mt-auto border-top d-flex flex-column gap-2">
                        <div className="d-flex align-items-center gap-2">
                            <label htmlFor={`stage-${app.id}`} className="visually-hidden">
                                Change Stage
                            </label>
                            <select
                                id={`stage-${app.id}`}
                                className="form-select form-select-sm"
                                value={app.stage}
                                disabled={isUpdating}
                                onChange={(e) => handleStageChange(app.id, e.target.value)}
                            >
                                {STAGES.map((stage) => (
                                    <option key={stage.key} value={stage.key}>
                                        {stage.label}
                                    </option>
                                ))}
                            </select>
                            {isUpdating && (
                                <div className="spinner-border spinner-border-sm text-primary flex-shrink-0" role="status">
                                    <span className="visually-hidden">Saving...</span>
                                </div>
                            )}
                        </div>

                        <div className="d-flex flex-wrap gap-1">
                            <button
                                type="button"
                                className="btn btn-sm btn-outline-primary flex-grow-1"
                                onClick={() => openAnalysisModal(app.id)}
                            >
                                <i className="bi bi-stars me-1" />
                                {app.interview?.status === 'completed' ? 'Interview Report' : 'AI Analysis'}
                            </button>
                            <a
                                href={app.cv_download_url}
                                className="btn btn-sm btn-outline-secondary"
                                title="Download PDF Resume"
                            >
                                <i className="bi bi-file-earmark-pdf" />
                            </a>
                            {!app.interview && app.stage !== 'interview_pending' && (
                                <button
                                    type="button"
                                    className="btn btn-sm btn-outline-warning"
                                    title="Invite to AI Interview Now"
                                    disabled={isUpdating}
                                    onClick={() => handleStageChange(app.id, 'interview_pending')}
                                >
                                    <i className="bi bi-chat-dots" />
                                </button>
                            )}
                            {app.stage !== 'shortlisted' && (
                                <button
                                    type="button"
                                    className="btn btn-sm btn-outline-success"
                                    title="Quick Shortlist"
                                    disabled={isUpdating}
                                    onClick={() => handleStageChange(app.id, 'shortlisted')}
                                >
                                    <i className="bi bi-check-lg" />
                                </button>
                            )}
                            {app.stage !== 'rejected' && (
                                <button
                                    type="button"
                                    className="btn btn-sm btn-outline-danger"
                                    title="Quick Reject"
                                    disabled={isUpdating}
                                    onClick={() => handleStageChange(app.id, 'rejected')}
                                >
                                    <i className="bi bi-x-lg" />
                                </button>
                            )}
                        </div>
                    </div>

                    {!compact && (
                        <div className="mt-1">
                            <span className={`badge rounded-pill ${meta.badge}`}>{meta.label}</span>
                        </div>
                    )}
                </div>
            </div>
        );
    };

    return (
        <div className="card">
            {/* Header */}
            <div className="card-header bg-white py-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                <div>
                    <h2 className="h6 fw-bold mb-0">
                        <i className="bi bi-kanban me-2 text-primary" />
                        ATS Applications Board
                        <span className="badge rounded-pill text-bg-light border text-dark ms-2">
                            {stageCounts.all || 0} Total
                        </span>
                    </h2>
                    <div className="small text-muted">
                        Sorted by AI Match Score (highest first) &middot; Threshold: {minMatchScore}%
                    </div>
                </div>
                <div className="d-flex flex-wrap align-items-center gap-2">
                    {exportUrl && (
                        <a href={exportUrl} className="btn btn-sm btn-outline-primary">
                            <i className="bi bi-download me-1" />
                            Export CSV
                        </a>
                    )}
                    <div className="btn-group btn-group-sm" role="group" aria-label="View mode">
                        <button
                            type="button"
                            className={`btn ${viewMode === 'kanban' ? 'btn-primary' : 'btn-outline-secondary'}`}
                            onClick={() => setViewMode('kanban')}
                        >
                            <i className="bi bi-columns-gap me-1" />
                            Kanban
                        </button>
                        <button
                            type="button"
                            className={`btn ${viewMode === 'cards' ? 'btn-primary' : 'btn-outline-secondary'}`}
                            onClick={() => setViewMode('cards')}
                        >
                            <i className="bi bi-grid me-1" />
                            Cards
                        </button>
                    </div>
                    <button
                        type="button"
                        className="btn btn-sm btn-outline-secondary"
                        onClick={() => fetchApplications()}
                        disabled={loading}
                        title="Refresh Applications"
                    >
                        <i className={`bi bi-arrow-clockwise ${loading ? 'opacity-50' : ''}`} />
                    </button>
                </div>
            </div>

            <div className="card-body">
                {/* Inline toast notification */}
                {toast && (
                    <div
                        className={`alert alert-${toast.type} alert-dismissible fade show py-2 small d-flex align-items-center gap-2 mb-3`}
                        role="status"
                    >
                        <i className={`bi ${toast.type === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill'}`} />
                        <span>{toast.message}</span>
                        <button
                            type="button"
                            className="btn-close btn-sm py-2"
                            aria-label="Close"
                            onClick={() => setToast(null)}
                        />
                    </div>
                )}

                {/* Quick Summary Stats */}
                <div className="row g-2 mb-3">
                    <div className="col-6 col-lg-3">
                        <div className="border rounded-3 p-2 bg-light text-center">
                            <div className="small text-muted">Showing</div>
                            <div className="fw-bold fs-5">{summaryStats.shown}</div>
                        </div>
                    </div>
                    <div className="col-6 col-lg-3">
                        <div className="border rounded-3 p-2 bg-light text-center">
                            <div className="small text-muted">Avg AI Score</div>
                            <div className="fw-bold fs-5 text-primary">
                                {summaryStats.avgScore !== null ? `${summaryStats.avgScore}%` : '—'}
                            </div>
                        </div>
                    </div>
                    <div className="col-6 col-lg-3">
                        <div className="border rounded-3 p-2 bg-light text-center">
                            <div className="small text-muted">Qualified (&ge; {minMatchScore}%)</div>
                            <div className="fw-bold fs-5 text-success">{summaryStats.qualified}</div>
                        </div>
                    </div>
                    <div className="col-6 col-lg-3">
                        <div className="border rounded-3 p-2 bg-light text-center">
                            <div className="small text-muted">With Interview</div>
                            <div className="fw-bold fs-5 text-dark">{summaryStats.interviews}</div>
                        </div>
                    </div>
                </div>

                {/* Live Search & Score Filter Toolbar */}
                <div className="row g-2 align-items-end mb-3">
                    <div className="col-md-6">
                        <label htmlFor="ats-search" className="form-label small fw-medium mb-1">
                            Live Search
                        </label>
                        <div className="input-group input-group-sm">
                            <span className="input-group-text bg-white">
                                <i className="bi bi-search text-muted" />
                            </span>
                            <input
                                id="ats-search"
                                type="text"
                                className="form-control border-start-0"
                                placeholder="Search candidate name, email, or skill..."
                                value={searchInput}
                                onChange={(e) => setSearchInput(e.target.value)}
                            />
                            {searchInput && (
                                <button
                                    type="button"
                                    className="btn btn-outline-secondary"
                                    onClick={() => setSearchInput('')}
                                >
                                    <i className="bi bi-x" />
                                </button>
                            )}
                        </div>
                    </div>
                    <div className="col-md-4">
                        <label htmlFor="ats-score-range" className="form-label small fw-medium mb-1">
                            AI Match Score Range
                        </label>
                        <select
                            id="ats-score-range"
                            className="form-select form-select-sm"
                            value={scoreRange}
                            onChange={(e) => setScoreRange(e.target.value)}
                        >
                            {SCORE_RANGES.map((range) => (
                                <option key={range.key} value={range.key}>
                                    {range.label}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="col-md-2">
                        <button type="button" className="btn btn-sm btn-outline-secondary w-100" onClick={resetFilters}>
                            Reset Filters
                        </button>
                    </div>
                </div>

                {/* Stage Filter Tabs */}
                <div className="d-flex flex-wrap gap-1 mb-4 pb-2 border-bottom">
                    <button
                        type="button"
                        className={`btn btn-sm rounded-pill ${activeStage === 'all' ? 'btn-dark' : 'btn-outline-secondary'}`}
                        onClick={() => setActiveStage('all')}
                    >
                        All
                        <span className={`badge rounded-pill ms-1 ${activeStage === 'all' ? 'bg-white text-dark' : 'text-bg-light'}`}>
                            {stageCounts.all || 0}
                        </span>
                    </button>
                    {STAGES.map((stage) => {
                        const isActive = activeStage === stage.key;
                        return (
                            <button
                                key={stage.key}
                                type="button"
                                className={`btn btn-sm rounded-pill ${isActive ? 'btn-primary' : 'btn-outline-secondary'}`}
                                onClick={() => setActiveStage(stage.key)}
                            >
                                {stage.label}
                                <span className={`badge rounded-pill ms-1 ${isActive ? 'bg-white text-primary' : 'text-bg-light'}`}>
                                    {stageCounts[stage.key] || 0}
                                </span>
                            </button>
                        );
                    })}
                </div>

                {/* Error State */}
                {error && (
                    <div className="alert alert-danger d-flex justify-content-between align-items-center">
                        <span>
                            <i className="bi bi-exclamation-octagon-fill me-2" />
                            {error}
                        </span>
                        <button type="button" className="btn btn-sm btn-outline-danger" onClick={() => fetchApplications()}>
                            Retry
                        </button>
                    </div>
                )}

                {/* Loading State */}
                {loading && (
                    <div className="text-center py-5 text-muted">
                        <div className="spinner-border text-primary mb-2" role="status" />
                        <div className="small">Loading applicants...</div>
                    </div>
                )}

                {/* Empty State */}
                {!loading && !error && applications.length === 0 && (
                    <div className="text-center py-5 text-muted">
                        <i className="bi bi-inbox fs-1 d-block mb-2" />
                        <div className="fw-semibold text-dark">No applications match your filters</div>
                        <p className="small mb-3">Try adjusting your search keyword, stage tab, or score range.</p>
                        {(searchQuery || activeStage !== 'all' || scoreRange !== 'all') && (
                            <button type="button" className="btn btn-sm btn-primary" onClick={resetFilters}>
                                Clear Filters
                            </button>
                        )}
                    </div>
                )}

                {/* Kanban View */}
                {!loading && !error && applications.length > 0 && viewMode === 'kanban' && (
                    <div className="d-flex gap-3 overflow-auto pb-2" style={{ alignItems: 'flex-start' }}>
                        {visibleStages.map((stage) => {
                            const columnApps = applications.filter((a) => a.stage === stage.key);
                            return (
                                <div
                                    key={stage.key}
                                    className="bg-light border rounded-3 p-2 flex-shrink-0"
                                    style={{ width: activeStage === 'all' ? '290px' : '100%', borderTop: `3px solid ${stage.accent}` }}
                                >
                                    <div className="d-flex justify-content-between align-items-center px-1 mb-2">
                                        <span className="fw-semibold small">{stage.label}</span>
                                        <span className={`badge rounded-pill ${stage.badge}`}>{columnApps.length}</span>
                                    </div>
                                    <div className="d-flex flex-column gap-2">
                                        {columnApps.length === 0 ? (
                                            <div className="text-center text-muted small py-4 border border-dashed rounded-2 bg-white">
                                                No candidates
                                            </div>
                                        ) : (
                                            columnApps.map((app) => renderApplicantCard(app, activeStage === 'all'))
                                        )}
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                )}

                {/* Cards Grid View */}
                {!loading && !error && applications.length > 0 && viewMode === 'cards' && (
                    <div className="row g-3">
                        {applications.map((app) => (
                            <div key={app.id} className="col-md-6 col-xl-4">
                                {renderApplicantCard(app, false)}
                            </div>
                        ))}
                    </div>
                )}
            </div>

            {/* Full AI Analysis Modal */}
            {modalOpen && (
                <>
                    <div
                        className="modal fade show d-block"
                        tabIndex="-1"
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="aiAnalysisModalTitle"
                        onClick={(e) => {
                            if (e.target === e.currentTarget) setModalOpen(false);
                        }}
                    >
                        <div className="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                            <div className="modal-content shadow-lg">
                                <div className="modal-header">
                                    <div>
                                        <h3 className="modal-title h5 fw-bold mb-0" id="aiAnalysisModalTitle">
                                            <i className="bi bi-stars text-primary me-2" />
                                            AI Candidate Analysis
                                        </h3>
                                        <div className="small text-muted">{jobTitle}</div>
                                    </div>
                                    <button
                                        type="button"
                                        className="btn-close"
                                        aria-label="Close"
                                        onClick={() => setModalOpen(false)}
                                    />
                                </div>

                                <div className="modal-body">
                                    {analysisLoading && (
                                        <div className="text-center py-5 text-muted">
                                            <div className="spinner-border text-primary mb-2" role="status" />
                                            <div className="small">Loading full AI analysis...</div>
                                        </div>
                                    )}

                                    {analysisError && (
                                        <div className="alert alert-danger">{analysisError}</div>
                                    )}

                                    {!analysisLoading && !analysisError && selectedAnalysis && (
                                        <div className="d-flex flex-column gap-4">
                                            {/* Candidate & Stage Switcher */}
                                            <div className="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 pb-3 border-bottom">
                                                <div className="d-flex align-items-center gap-3">
                                                    <CandidateAvatar candidate={selectedAnalysis.candidate} size={46} />
                                                    <div>
                                                        <div className="h5 fw-bold mb-0">{selectedAnalysis.candidate.name}</div>
                                                        <div className="small text-muted">{selectedAnalysis.candidate.email}</div>
                                                    </div>
                                                </div>
                                                <div className="d-flex align-items-center gap-2">
                                                    <label htmlFor="modal-stage-select" className="small text-muted mb-0">
                                                        Stage:
                                                    </label>
                                                    <select
                                                        id="modal-stage-select"
                                                        className="form-select form-select-sm"
                                                        style={{ width: 'auto' }}
                                                        value={selectedAnalysis.stage}
                                                        disabled={Boolean(updatingIds[selectedAnalysis.id])}
                                                        onChange={(e) => handleStageChange(selectedAnalysis.id, e.target.value)}
                                                    >
                                                        {STAGES.map((s) => (
                                                            <option key={s.key} value={s.key}>
                                                                {s.label}
                                                            </option>
                                                        ))}
                                                    </select>
                                                </div>
                                            </div>

                                            {/* Match Score Bar */}
                                            <div>
                                                <div className="d-flex justify-content-between align-items-center mb-1">
                                                    <span className="fw-semibold small text-uppercase text-muted">AI Match Score</span>
                                                    <span className={`badge rounded-pill ${scoreBadgeClass(selectedAnalysis.match_score, selectedAnalysis.job.min_match_score)}`}>
                                                        {selectedAnalysis.match_score !== null && selectedAnalysis.match_score !== undefined
                                                            ? `${selectedAnalysis.match_score}% (Min ${selectedAnalysis.job.min_match_score}%)`
                                                            : 'Pending Evaluation'}
                                                    </span>
                                                </div>
                                                <div className="progress" style={{ height: '10px' }}>
                                                    <div
                                                        className={`progress-bar ${scoreProgressClass(selectedAnalysis.match_score, selectedAnalysis.job.min_match_score)}`}
                                                        role="progressbar"
                                                        style={{ width: `${selectedAnalysis.match_score ?? 0}%` }}
                                                        aria-valuenow={selectedAnalysis.match_score ?? 0}
                                                        aria-valuemin="0"
                                                        aria-valuemax="100"
                                                    />
                                                </div>
                                            </div>

                                            {/* Summary */}
                                            <div className="bg-light border rounded-3 p-3">
                                                <div className="small fw-bold text-uppercase text-muted mb-1">AI HR Summary</div>
                                                <p className="mb-0 text-secondary" style={{ whiteSpace: 'pre-line' }}>
                                                    {selectedAnalysis.summary || 'Automated CV screening is still pending for this application.'}
                                                </p>
                                            </div>

                                            {/* Private Recruiter Notes */}
                                            {notesUrlTemplate && (
                                                <div className="border rounded-3 p-3">
                                                    <div className="d-flex justify-content-between align-items-center mb-2">
                                                        <label htmlFor="recruiter-notes-input" className="small fw-bold text-uppercase text-muted mb-0">
                                                            <i className="bi bi-journal-text me-1" />
                                                            Private Recruiter Notes
                                                        </label>
                                                        <span className="small text-muted">Internal only</span>
                                                    </div>
                                                    <textarea
                                                        id="recruiter-notes-input"
                                                        className="form-control form-control-sm mb-2"
                                                        rows="2"
                                                        maxLength={3000}
                                                        placeholder="Add interview feedback, salary expectations, or hiring manager notes..."
                                                        value={notesInput}
                                                        onChange={(e) => setNotesInput(e.target.value)}
                                                    />
                                                    <div className="d-flex justify-content-end">
                                                        <button
                                                            type="button"
                                                            className="btn btn-sm btn-primary"
                                                            disabled={savingNotes}
                                                            onClick={() => handleSaveNotes(selectedAnalysis.id)}
                                                        >
                                                            {savingNotes ? 'Saving...' : 'Save Notes'}
                                                        </button>
                                                    </div>
                                                </div>
                                            )}

                                            {/* Skills Breakdown */}
                                            <div className="row g-3">
                                                <div className="col-md-6">
                                                    <div className="border rounded-3 p-3 h-100">
                                                        <div className="small fw-bold text-success mb-2">
                                                            <i className="bi bi-check-circle-fill me-1" />
                                                            Matched Skills ({selectedAnalysis.matched_skills.length})
                                                        </div>
                                                        {selectedAnalysis.matched_skills.length > 0 ? (
                                                            <SkillChips skills={selectedAnalysis.matched_skills} variant="matched" limit={50} />
                                                        ) : (
                                                            <div className="small text-muted">None identified yet.</div>
                                                        )}
                                                    </div>
                                                </div>
                                                <div className="col-md-6">
                                                    <div className="border rounded-3 p-3 h-100">
                                                        <div className="small fw-bold text-danger mb-2">
                                                            <i className="bi bi-x-circle-fill me-1" />
                                                            Missing Skills ({selectedAnalysis.missing_skills.length})
                                                        </div>
                                                        {selectedAnalysis.missing_skills.length > 0 ? (
                                                            <SkillChips skills={selectedAnalysis.missing_skills} variant="missing" limit={50} />
                                                        ) : (
                                                            <div className="small text-muted">No missing skills!</div>
                                                        )}
                                                    </div>
                                                </div>
                                            </div>

                                            {/* Interview Status & Report */}
                                            <div className="border rounded-3 p-3">
                                                <div className="d-flex justify-content-between align-items-center mb-2">
                                                    <div className="small fw-bold text-uppercase text-muted">
                                                        <i className="bi bi-chat-square-text me-1" />
                                                        AI Interview Status
                                                    </div>
                                                    {selectedAnalysis.interview ? (
                                                        <span className={`badge rounded-pill ${INTERVIEW_BADGES[selectedAnalysis.interview.status] || 'text-bg-secondary'} text-capitalize`}>
                                                            {selectedAnalysis.interview.status.replace('_', ' ')}
                                                        </span>
                                                    ) : (
                                                        <span className="badge rounded-pill text-bg-light border text-muted">Not Scheduled</span>
                                                    )}
                                                </div>

                                                {selectedAnalysis.interview ? (
                                                    <div className="d-flex flex-column gap-2 small">
                                                        <div className="input-group input-group-sm">
                                                            <span className="input-group-text">Link</span>
                                                            <input
                                                                type="text"
                                                                className="form-control bg-white"
                                                                readOnly
                                                                value={selectedAnalysis.interview.interview_url}
                                                            />
                                                            <button
                                                                type="button"
                                                                className="btn btn-outline-primary"
                                                                onClick={() => handleCopyLink(selectedAnalysis.interview.interview_url)}
                                                            >
                                                                <i className="bi bi-clipboard me-1" />
                                                                Copy
                                                            </button>
                                                        </div>

                                                        {selectedAnalysis.interview.hiring_recommendation && (
                                                            <div className={`alert alert-${selectedAnalysis.interview.hiring_recommendation.variant} d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-1 py-2`}>
                                                                <div>
                                                                    <div className="fw-bold">
                                                                        <i className={`bi ${selectedAnalysis.interview.hiring_recommendation.should_hire ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill'} me-1`} />
                                                                        AI Decision: {selectedAnalysis.interview.hiring_recommendation.label}
                                                                    </div>
                                                                    <div className="small">
                                                                        {selectedAnalysis.interview.hiring_recommendation.should_hire
                                                                            ? 'Recommended to hire based on interview performance.'
                                                                            : 'Not strongly recommended for hire without further review.'}
                                                                    </div>
                                                                </div>
                                                                <div className="d-flex gap-1 flex-shrink-0">
                                                                    {selectedAnalysis.stage !== 'hired' && (
                                                                        <button
                                                                            type="button"
                                                                            className="btn btn-sm btn-success"
                                                                            disabled={Boolean(updatingIds[selectedAnalysis.id])}
                                                                            onClick={() => handleStageChange(selectedAnalysis.id, 'hired')}
                                                                        >
                                                                            <i className="bi bi-check-lg me-1" />
                                                                            Hire Candidate
                                                                        </button>
                                                                    )}
                                                                    {selectedAnalysis.stage !== 'rejected' && (
                                                                        <button
                                                                            type="button"
                                                                            className="btn btn-sm btn-outline-danger"
                                                                            disabled={Boolean(updatingIds[selectedAnalysis.id])}
                                                                            onClick={() => handleStageChange(selectedAnalysis.id, 'rejected')}
                                                                        >
                                                                            Reject
                                                                        </button>
                                                                    )}
                                                                </div>
                                                            </div>
                                                        )}

                                                        {selectedAnalysis.interview.ai_overall_score !== null &&
                                                            selectedAnalysis.interview.ai_overall_score !== undefined && (
                                                                <div className="mt-1">
                                                                    <div className="d-flex justify-content-between align-items-center mb-1">
                                                                        <strong>Overall Interview Score</strong>
                                                                        <span className="badge text-bg-success">
                                                                            {selectedAnalysis.interview.ai_overall_score}%
                                                                        </span>
                                                                    </div>
                                                                    <div className="progress" style={{ height: '8px' }}>
                                                                        <div
                                                                            className="progress-bar bg-success"
                                                                            role="progressbar"
                                                                            style={{ width: `${selectedAnalysis.interview.ai_overall_score}%` }}
                                                                        />
                                                                    </div>
                                                                </div>
                                                            )}

                                                        {selectedAnalysis.interview.ai_evaluation_report && (
                                                            <div className="bg-light border rounded-3 p-3 mt-2">
                                                                <div className="fw-bold text-uppercase text-muted mb-1" style={{ fontSize: '0.72rem' }}>
                                                                    <i className="bi bi-file-text me-1" />
                                                                    AI Evaluation Report
                                                                </div>
                                                                <div className="text-secondary" style={{ whiteSpace: 'pre-line', lineHeight: 1.55 }}>
                                                                    {selectedAnalysis.interview.ai_evaluation_report}
                                                                </div>
                                                            </div>
                                                        )}

                                                        {(selectedAnalysis.interview.started_at || selectedAnalysis.interview.completed_at) && (
                                                            <div className="d-flex flex-wrap align-items-center gap-3 text-muted mt-1" style={{ fontSize: '0.78rem' }}>
                                                                {selectedAnalysis.interview.started_at && (
                                                                    <span>
                                                                        <i className="bi bi-play-circle me-1" />
                                                                        Started: {new Date(selectedAnalysis.interview.started_at).toLocaleString()}
                                                                    </span>
                                                                )}
                                                                {selectedAnalysis.interview.completed_at && (
                                                                    <span>
                                                                        <i className="bi bi-check-circle me-1" />
                                                                        Completed: {new Date(selectedAnalysis.interview.completed_at).toLocaleString()}
                                                                    </span>
                                                                )}
                                                                <span className={`badge rounded-pill ${(selectedAnalysis.interview.tab_switches || 0) === 0 ? 'text-bg-success' : 'text-bg-warning'}`}>
                                                                    <i className="bi bi-shield-check me-1" />
                                                                    Tab Switches: {selectedAnalysis.interview.tab_switches || 0}
                                                                </span>
                                                            </div>
                                                        )}

                                                        {selectedAnalysis.interview.messages?.length > 0 && (
                                                            <div className="mt-2">
                                                                <button
                                                                    type="button"
                                                                    className="btn btn-sm btn-outline-secondary"
                                                                    onClick={() => setShowTranscript((prev) => !prev)}
                                                                >
                                                                    <i className={`bi ${showTranscript ? 'bi-chevron-up' : 'bi-chat-left-text'} me-1`} />
                                                                    {showTranscript
                                                                        ? 'Hide Full Q&A Transcript'
                                                                        : `View Full Q&A Transcript (${selectedAnalysis.interview.messages.length} messages)`}
                                                                </button>

                                                                {showTranscript && (
                                                                    <div className="mt-2 border rounded-3 p-3 bg-light d-flex flex-column gap-2" style={{ maxHeight: '280px', overflowY: 'auto' }}>
                                                                        {selectedAnalysis.interview.messages.map((msg) => (
                                                                            <div
                                                                                key={msg.id}
                                                                                className={`p-2 rounded-3 small ${
                                                                                    msg.sender === 'ai'
                                                                                        ? 'bg-white border'
                                                                                        : 'bg-warning-subtle border border-warning-subtle'
                                                                                }`}
                                                                            >
                                                                                <div className="fw-bold mb-1" style={{ fontSize: '0.72rem' }}>
                                                                                    {msg.sender === 'ai'
                                                                                        ? `AI Interviewer (Q${msg.question_number || ''})`
                                                                                        : 'Candidate Answer'}
                                                                                </div>
                                                                                <div style={{ whiteSpace: 'pre-wrap' }}>{msg.message}</div>
                                                                            </div>
                                                                        ))}
                                                                    </div>
                                                                )}
                                                            </div>
                                                        )}
                                                    </div>
                                                ) : (
                                                    <p className="small text-muted mb-0">
                                                        No interview has been generated yet. Move the candidate to{' '}
                                                        <strong>Interview Pending</strong> to generate an invite token automatically.
                                                    </p>
                                                )}
                                            </div>
                                        </div>
                                    )}
                                </div>

                                <div className="modal-footer flex-wrap gap-2">
                                    {selectedAnalysis && (
                                        <div className="d-flex flex-wrap gap-2 me-auto">
                                            <a
                                                href={selectedAnalysis.cv_download_url}
                                                className="btn btn-outline-primary btn-sm"
                                            >
                                                <i className="bi bi-file-earmark-pdf me-1" />
                                                Download CV
                                            </a>
                                            {reanalyzeUrlTemplate && (
                                                <button
                                                    type="button"
                                                    className="btn btn-outline-secondary btn-sm"
                                                    disabled={reanalyzing}
                                                    onClick={() => handleReanalyze(selectedAnalysis.id)}
                                                >
                                                    <i className="bi bi-arrow-repeat me-1" />
                                                    {reanalyzing ? 'Re-Analyzing...' : 'Re-Analyze CV'}
                                                </button>
                                            )}
                                            <button
                                                type="button"
                                                className="btn btn-outline-dark btn-sm"
                                                onClick={() => window.print()}
                                            >
                                                <i className="bi bi-printer me-1" />
                                                Print / PDF
                                            </button>
                                        </div>
                                    )}
                                    <button type="button" className="btn btn-secondary btn-sm" onClick={() => setModalOpen(false)}>
                                        Close
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div className="modal-backdrop fade show" />
                </>
            )}
        </div>
    );
}
