    <style>
        .pembahasan-shell {
            max-width: 960px;
            margin: 0 auto;
        }

        .question-card-item {
            scroll-margin-top: 90px;
        }

        .question-body {
            font-size: 1.04rem;
            line-height: 1.75;
            color: #0f172a;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        [data-bs-theme="dark"] .question-body {
            color: #f1f5f9;
        }

        .opt-box {
            padding: 0.85rem 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            margin-bottom: 0.55rem;
            background-color: #ffffff;
            color: #1e293b;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        [data-bs-theme="dark"] .opt-box {
            background-color: #0f172a;
            border-color: #334155;
            color: #e2e8f0;
        }

        .opt-box-correct {
            background-color: #dcfce7 !important;
            border-color: #16a34a !important;
            color: #14532d !important;
            font-weight: 600;
        }

        [data-bs-theme="dark"] .opt-box-correct {
            background-color: rgba(22, 163, 74, 0.22) !important;
            border-color: #22c55e !important;
            color: #bbf7d0 !important;
        }

        .opt-box-wrong {
            background-color: #fee2e2 !important;
            border-color: #dc2626 !important;
            color: #7f1d1d !important;
        }

        [data-bs-theme="dark"] .opt-box-wrong {
            background-color: rgba(220, 38, 38, 0.22) !important;
            border-color: #ef4444 !important;
            color: #fecaca !important;
        }

        .opt-box-tkp-selected {
            background-color: #dbeafe !important;
            border-color: #2563eb !important;
            color: #1e3a8a !important;
            font-weight: 600;
        }

        [data-bs-theme="dark"] .opt-box-tkp-selected {
            background-color: rgba(37, 99, 235, 0.22) !important;
            border-color: #60a5fa !important;
            color: #bfdbfe !important;
        }

        .discussion-box {
            background-color: #eff6ff;
            border: 1px solid #bfdbfe;
            border-left: 4px solid #2563eb;
            color: #1e3a8a;
            border-radius: 0.75rem;
            padding: 1rem 1.1rem;
            font-size: 0.96rem;
            line-height: 1.7;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        [data-bs-theme="dark"] .discussion-box {
            background-color: rgba(30, 58, 138, 0.24);
            border-color: rgba(96, 165, 250, 0.35);
            border-left-color: #60a5fa;
            color: #dbeafe;
        }

        .jump-num-btn {
            width: 38px;
            height: 36px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            font-weight: 700;
            border-radius: 0.5rem;
        }

        @media (max-width: 575.98px) {
            .question-body {
                font-size: 0.98rem;
            }

            .opt-box {
                padding: 0.75rem 0.85rem;
                font-size: 0.94rem;
            }

            .discussion-box {
                padding: 0.85rem 0.95rem;
                font-size: 0.92rem;
            }
        }

        @media print {
            nav, .sidenav, .navbar, .btn, .floating-wa-btn, .floating-wa-pill, .btn-scroll-top, header, footer, .no-print {
                display: none !important;
            }
            body, .db-content, .container-fluid, .pembahasan-shell {
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
                width: 100% !important;
                max-width: 100% !important;
            }
            .question-card-item {
                display: block !important;
            }
            .print-header {
                display: block !important;
                margin-bottom: 20px;
                padding-bottom: 12px;
                border-bottom: 2px solid #0f172a;
            }
            .card {
                border: 1px solid #cbd5e1 !important;
                box-shadow: none !important;
                page-break-inside: avoid;
                break-inside: avoid;
                margin-bottom: 18px !important;
            }
            .opt-box, .opt-box-correct, .opt-box-wrong, .opt-box-tkp-selected, .discussion-box {
                background: #ffffff !important;
                color: #0f172a !important;
            }
            .badge {
                border: 1px solid #64748b !important;
                color: #0f172a !important;
                background: #f1f5f9 !important;
            }
        }

        @media screen {
            .print-header {
                display: none;
            }
        }
    </style>
