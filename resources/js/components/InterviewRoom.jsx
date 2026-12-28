import React, { useCallback, useEffect, useRef, useState } from 'react';

function TypingIndicator() {
    return (
        <div className="d-flex align-items-start gap-2 mb-3">
            <div
                className="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center flex-shrink-0"
                style={{ width: '36px', height: '36px' }}
            >
                <i className="bi bi-robot" />
            </div>
            <div className="bg-white border rounded-4 px-3 py-2 shadow-sm d-inline-flex align-items-center gap-2">
                <span className="hm-typing-dots" aria-hidden="true">
                    <span />
                    <span />
                    <span />
                </span>
                <span className="small text-muted">AI Interviewer is thinking...</span>
            </div>
        </div>
    );
}

export default function InterviewRoom({ stateUrl, startUrl, messageUrl, tabSwitchUrl, jobsUrl, logoUrl, csrfToken }) {
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [tabNotice, setTabNotice] = useState(false);
    const [interview, setInterview] = useState(null);
    const [input, setInput] = useState('');
    const [starting, setStarting] = useState(false);
    const [sending, setSending] = useState(false);
    const [completionMessage, setCompletionMessage] = useState('');

    const bottomRef = useRef(null);
    const textareaRef = useRef(null);

    const loadState = useCallback(async () => {
        setLoading(true);
        setError('');
        try {
            const response = await fetch(stateUrl, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!response.ok) {
                throw new Error(
                    response.status === 404
                        ? 'This interview link is invalid or has expired.'
                        : `Unable to load interview (HTTP ${response.status}).`
                );
            }
            const data = await response.json();
            setInterview(data);
        } catch (err) {
            setError(err.message || 'Unable to connect to the interview room.');
        } finally {
            setLoading(false);
        }
    }, [stateUrl]);

    useEffect(() => {
        loadState();
    }, [loadState]);

    useEffect(() => {
        bottomRef.current?.scrollIntoView({ behavior: 'smooth' });
    }, [interview?.messages?.length, sending]);

    // Track tab switches during active in-progress interview
    useEffect(() => {
        if (!tabSwitchUrl || interview?.status !== 'in_progress') return;

        const onVisibilityChange = () => {
            if (document.hidden) {
                setTabNotice(true);
                fetch(tabSwitchUrl, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    credentials: 'same-origin',
                    keepalive: true,
                }).catch(() => {});
            }
        };

        document.addEventListener('visibilitychange', onVisibilityChange);
        return () => document.removeEventListener('visibilitychange', onVisibilityChange);
    }, [interview?.status, tabSwitchUrl, csrfToken]);

    const handleStart = async () => {
        setStarting(true);
        setError('');
        try {
            const response = await fetch(startUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
            });
            const data = await response.json();
            if (!response.ok) {
                if (response.status === 409) {
                    await loadState();
                    return;
                }
                throw new Error(data.message || 'Unable to start the interview.');
            }
            setInterview(data);
            setTimeout(() => textareaRef.current?.focus(), 100);
        } catch (err) {
            setError(err.message || 'Failed to start interview session.');
        } finally {
            setStarting(false);
        }
    };

    const handleSend = async (e) => {
        e?.preventDefault();
        const text = input.trim();
        if (text.length < 2 || sending || interview?.completed) return;

        setSending(true);
        setError('');

        // Optimistically display candidate answer while AI responds
        const tempId = `temp-${Date.now()}`;
        const optimisticMessage = {
            id: tempId,
            sender: 'candidate',
            message: text,
            question_number: interview.current_question_number,
        };

        setInterview((prev) => ({
            ...prev,
            messages: [...(prev?.messages || []), optimisticMessage],
        }));
        setInput('');

        try {
            const response = await fetch(messageUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
                body: JSON.stringify({ message: text }),
            });

            const data = await response.json();
            if (!response.ok) {
                throw new Error(data.message || 'Could not submit your response.');
            }

            setInterview(data);
            if (data.completion_message) {
                setCompletionMessage(data.completion_message);
            }
            if (!data.completed) {
                setTimeout(() => textareaRef.current?.focus(), 100);
            }
        } catch (err) {
            // Restore input and remove optimistic message on error
            setInterview((prev) => ({
                ...prev,
                messages: (prev?.messages || []).filter((m) => m.id !== tempId),
            }));
            setInput(text);
            setError(err.message || 'Failed to send your answer. Please try again.');
        } finally {
            setSending(false);
        }
    };

    const handleKeyDown = (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            handleSend();
        }
    };

    if (loading) {
        return (
            <div className="d-flex flex-column justify-content-center align-items-center py-5 text-muted">
                <div className="spinner-border text-primary mb-3" role="status" />
                <div>Preparing your interview room...</div>
            </div>
        );
    }

    if (error && !interview) {
        return (
            <div className="card p-5 text-center mx-auto my-5 shadow-sm" style={{ maxWidth: '520px' }}>
                <i className="bi bi-exclamation-triangle-fill text-danger fs-1 mb-3" />
                <h1 className="h5 fw-bold mb-2">Interview Unavailable</h1>
                <p className="text-muted small mb-4">{error}</p>
                <a href={jobsUrl} className="btn btn-primary btn-sm px-4">
                    Browse Open Jobs
                </a>
            </div>
        );
    }

    const total = interview.total_questions || 6;
    const currentQ = interview.current_question_number || 0;
    const progressPct = interview.completed
        ? 100
        : interview.status === 'pending'
        ? 0
        : Math.min(100, Math.round(((interview.answered_count || 0) / total) * 100));

    return (
        <div className="d-flex flex-column flex-grow-1" style={{ minHeight: '100vh' }}>
            {/* Distraction-free Header */}
            <header className="text-white py-3 px-3 border-bottom" style={{ backgroundColor: '#1c120c', borderColor: 'rgba(200, 155, 60, 0.25)' }}>
                <div className="container" style={{ maxWidth: '880px' }}>
                    <div className="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                        <div className="d-flex align-items-center gap-3">
                            {logoUrl ? (
                                <img
                                    src={logoUrl}
                                    alt="HireMind AI Logo"
                                    className="rounded-2"
                                    style={{ height: '38px', width: 'auto', objectFit: 'contain' }}
                                />
                            ) : (
                                <span
                                    className="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary text-white"
                                    style={{ width: '38px', height: '38px' }}
                                >
                                    <i className="bi bi-robot fs-5" />
                                </span>
                            )}
                            <div>
                                <div className="fw-bold">{interview.job.title}</div>
                                <div className="small text-white-50">{interview.job.company} &middot; Automated AI Interview</div>
                            </div>
                        </div>

                        <div className="d-flex align-items-center gap-2">
                            {interview.status === 'in_progress' && (
                                <span className="badge rounded-pill text-bg-primary px-3 py-2">
                                    Question {currentQ} of {total}
                                </span>
                            )}
                            {interview.completed && (
                                <span className="badge rounded-pill text-bg-success px-3 py-2">
                                    <i className="bi bi-check-circle me-1" />
                                    Completed
                                </span>
                            )}
                        </div>
                    </div>

                    {interview.status !== 'pending' && (
                        <div className="progress mt-3 bg-secondary bg-opacity-25" style={{ height: '6px' }}>
                            <div
                                className={`progress-bar ${interview.completed ? 'bg-success' : 'bg-primary'}`}
                                role="progressbar"
                                style={{ width: `${progressPct}%`, transition: 'width 0.35s ease' }}
                                aria-valuenow={progressPct}
                                aria-valuemin="0"
                                aria-valuemax="100"
                            />
                        </div>
                    )}
                </div>
            </header>

            <main className="flex-grow-1 py-4 px-3 d-flex flex-column">
                <div className="container flex-grow-1 d-flex flex-column" style={{ maxWidth: '880px' }}>
                    {error && (
                        <div className="alert alert-danger py-2 small d-flex justify-content-between align-items-center mb-3">
                            <span>
                                <i className="bi bi-exclamation-octagon-fill me-2" />
                                {error}
                            </span>
                            <button type="button" className="btn-close btn-sm" onClick={() => setError('')} />
                        </div>
                    )}

                    {tabNotice && interview.status === 'in_progress' && (
                        <div className="alert alert-warning py-2 small d-flex justify-content-between align-items-center mb-3">
                            <span>
                                <i className="bi bi-shield-exclamation me-2" />
                                Tab switch detected. Please remain in this interview window until all questions are completed.
                            </span>
                            <button type="button" className="btn-close btn-sm" onClick={() => setTabNotice(false)} />
                        </div>
                    )}

                    {/* Pre-Interview Welcome Screen */}
                    {interview.status === 'pending' && (
                        <div className="card p-4 p-md-5 shadow-sm my-auto text-center mx-auto" style={{ maxWidth: '640px' }}>
                            <span
                                className="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary bg-opacity-10 text-primary mx-auto mb-3"
                                style={{ width: '68px', height: '68px', fontSize: '2rem' }}
                            >
                                <i className="bi bi-chat-dots-fill" />
                            </span>
                            <h1 className="h4 fw-bold mb-2">Welcome, {interview.candidate.name}!</h1>
                            <p className="text-muted mb-4">
                                You are about to begin your automated technical &amp; behavioral interview for{' '}
                                <strong>{interview.job.title}</strong> at <strong>{interview.job.company}</strong>.
                            </p>

                            <div className="row g-3 text-start small mb-4">
                                <div className="col-sm-4">
                                    <div className="bg-light border rounded-3 p-3 h-100">
                                        <i className="bi bi-list-ol text-primary fs-5 d-block mb-1" />
                                        <div className="fw-semibold">{total} Questions</div>
                                        <div className="text-muted">One targeted question at a time.</div>
                                    </div>
                                </div>
                                <div className="col-sm-4">
                                    <div className="bg-light border rounded-3 p-3 h-100">
                                        <i className="bi bi-clock text-primary fs-5 d-block mb-1" />
                                        <div className="fw-semibold">~15 Minutes</div>
                                        <div className="text-muted">Take your time to answer clearly.</div>
                                    </div>
                                </div>
                                <div className="col-sm-4">
                                    <div className="bg-light border rounded-3 p-3 h-100">
                                        <i className="bi bi-shield-check text-primary fs-5 d-block mb-1" />
                                        <div className="fw-semibold">Auto-Saved</div>
                                        <div className="text-muted">Every answer is securely recorded.</div>
                                    </div>
                                </div>
                            </div>

                            <button
                                type="button"
                                className="btn btn-primary btn-lg px-5"
                                onClick={handleStart}
                                disabled={starting}
                            >
                                {starting ? (
                                    <>
                                        <span className="spinner-border spinner-border-sm me-2" role="status" />
                                        Starting Interview...
                                    </>
                                ) : (
                                    <>
                                        <i className="bi bi-play-fill me-1" />
                                        Start AI Interview
                                    </>
                                )}
                            </button>
                        </div>
                    )}

                    {/* Completion Screen */}
                    {interview.completed && (
                        <div className="card p-4 p-md-5 shadow-sm my-auto text-center mx-auto" style={{ maxWidth: '620px' }}>
                            <span
                                className="d-inline-flex align-items-center justify-content-center rounded-circle bg-success bg-opacity-10 text-success mx-auto mb-3"
                                style={{ width: '76px', height: '76px', fontSize: '2.4rem' }}
                            >
                                <i className="bi bi-check-lg" />
                            </span>
                            <h1 className="h3 fw-bold mb-2">Interview Completed!</h1>
                            <p className="text-secondary mb-4">
                                {completionMessage ||
                                    'Thank you for completing your automated AI interview. Your responses have been evaluated and the AI Hiring Recommendation Report is now available on the Recruiter ATS Board.'}
                            </p>
                            <div className="bg-light border rounded-3 p-3 small text-muted mb-4">
                                <div className="d-flex justify-content-between mb-1">
                                    <span>Position</span>
                                    <strong className="text-dark">{interview.job.title}</strong>
                                </div>
                                <div className="d-flex justify-content-between mb-1">
                                    <span>Company</span>
                                    <strong className="text-dark">{interview.job.company}</strong>
                                </div>
                                <div className="d-flex justify-content-between">
                                    <span>Questions Answered</span>
                                    <strong className="text-dark">
                                        {interview.answered_count} / {total}
                                    </strong>
                                </div>
                            </div>
                            <a href={jobsUrl} className="btn btn-primary px-4">
                                <i className="bi bi-arrow-left me-1" />
                                Back to Job Board
                            </a>
                        </div>
                    )}

                    {/* Active Chat Session */}
                    {interview.status === 'in_progress' && (
                        <div className="card shadow-sm d-flex flex-column flex-grow-1 overflow-hidden">
                            <div
                                className="card-body p-3 p-md-4 overflow-auto"
                                style={{ maxHeight: '62vh', minHeight: '360px', backgroundColor: '#f8fafc' }}
                            >
                                {(interview.messages || []).map((msg) => {
                                    const isAi = msg.sender === 'ai';
                                    return (
                                        <div
                                            key={msg.id}
                                            className={`d-flex align-items-start gap-2 mb-3 ${
                                                isAi ? '' : 'flex-row-reverse'
                                            }`}
                                        >
                                            <div
                                                className={`rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 ${
                                                    isAi ? 'bg-primary text-white' : 'bg-dark text-white'
                                                }`}
                                                style={{ width: '36px', height: '36px' }}
                                            >
                                                <i className={`bi ${isAi ? 'bi-robot' : 'bi-person-fill'}`} />
                                            </div>
                                            <div
                                                className={`rounded-4 px-3 py-2 shadow-sm ${
                                                    isAi
                                                        ? 'bg-white border text-dark'
                                                        : 'bg-primary text-white'
                                                }`}
                                                style={{ maxWidth: '80%', whiteSpace: 'pre-wrap' }}
                                            >
                                                <div
                                                    className={`small fw-semibold mb-1 ${
                                                        isAi ? 'text-primary' : 'text-white-50'
                                                    }`}
                                                    style={{ fontSize: '0.72rem' }}
                                                >
                                                    {isAi
                                                        ? `AI Interviewer · Q${msg.question_number || 1}`
                                                        : 'Your Answer'}
                                                </div>
                                                <div style={{ lineHeight: 1.55 }}>{msg.message}</div>
                                            </div>
                                        </div>
                                    );
                                })}

                                {sending && <TypingIndicator />}
                                <div ref={bottomRef} />
                            </div>

                            <form onSubmit={handleSend} className="card-footer bg-white p-3 border-top">
                                <div className="mb-2">
                                    <textarea
                                        ref={textareaRef}
                                        className="form-control"
                                        rows="3"
                                        placeholder="Type your answer clearly and concisely... (Press Enter to send, Shift+Enter for new line)"
                                        value={input}
                                        maxLength={4000}
                                        disabled={sending}
                                        onChange={(e) => setInput(e.target.value)}
                                        onKeyDown={handleKeyDown}
                                    />
                                </div>
                                <div className="d-flex justify-content-between align-items-center">
                                    <span className="small text-muted">
                                        {input.length} / 4000 characters
                                    </span>
                                    <button
                                        type="submit"
                                        className="btn btn-primary px-4"
                                        disabled={sending || input.trim().length < 2}
                                    >
                                        {sending ? (
                                            <>
                                                <span className="spinner-border spinner-border-sm me-2" role="status" />
                                                Sending...
                                            </>
                                        ) : currentQ >= total ? (
                                            <>
                                                <i className="bi bi-check2-circle me-1" />
                                                Submit Final Answer
                                            </>
                                        ) : (
                                            <>
                                                <i className="bi bi-send-fill me-1" />
                                                Send Answer
                                            </>
                                        )}
                                    </button>
                                </div>
                            </form>
                        </div>
                    )}
                </div>
            </main>
        </div>
    );
}
