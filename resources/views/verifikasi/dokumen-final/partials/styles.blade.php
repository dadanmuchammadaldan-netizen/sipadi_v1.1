<style>
    :root {
        --verify-blue: #0868b8;
        --verify-blue-dark: #123b67;
        --verify-blue-soft: #eaf4fc;
        --verify-green: #16884a;
        --verify-green-soft: #effaf3;
        --verify-red: #9f1d35;
        --verify-red-soft: #fff0f2;
        --verify-text: #294564;
        --verify-muted: #71839a;
        --verify-border: #e3ebf2;
    }

    *, *::before, *::after {
        box-sizing: border-box;
    }

    html {
        min-height: 100%;
    }

    body {
        margin: 0;
        min-height: 100vh;
        color: var(--verify-text);
        background-color: #fff;
        background-image: url('{{ asset('images/VERIFIKASI DOKUMEN/BG_Verifikasi.png') }}');
        background-position: center top;
        background-repeat: no-repeat;
        background-size: 100% 100%;
        font-family: "Segoe UI", Arial, sans-serif;
        overflow-x: hidden;
    }

    .verification-page {
        position: relative;
        width: min(100%, 1040px);
        min-height: 100vh;
        margin: 0 auto;
        padding: 34px 22px 46px;
    }

    .verification-header {
        margin: 0 auto 25px;
        padding-top: 35px;
        text-align: center;
    }

    .verification-top-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        width: calc(100% + 96px);
        min-height: 58px;
        margin-left: -48px;
    }

    .verification-kicker {
        display: inline-flex;
        padding: 6px 12px;
        border: 1px solid #d7e7f3;
        border-radius: 999px;
        color: var(--verify-blue-dark);
        background: var(--verify-blue-soft);
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 1.2px;
    }

    .sipadi-logo {
        display: block;
        width: min(270px, 74vw);
        height: auto;
        margin: 15px auto 8px;
    }

    .verification-subtitle {
        margin: 0;
        color: var(--verify-muted);
        font-size: 13px;
    }

    .verification-status {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 14px;
        margin-top: 21px;
    }

    .verification-status::before,
    .verification-status::after {
        width: min(180px, 22vw);
        height: 1px;
        background: #cbdce9;
        content: "";
    }

    .status-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        border: 1px solid #cbe8d6;
        border-radius: 50%;
        color: var(--verify-green);
        background: var(--verify-green-soft);
        font-size: 22px;
        font-weight: 700;
    }

    .ui-icon {
        display: block;
        width: 1em;
        height: 1em;
        fill: none;
        stroke: currentColor;
        stroke-linecap: round;
        stroke-linejoin: round;
        stroke-width: 1.8;
    }

    .status-icon.cancelled {
        border-color: #f0c6ce;
        color: var(--verify-red);
        background: var(--verify-red-soft);
    }

    .status-title {
        margin: 9px 0 0;
        color: var(--verify-green);
        font-size: 17px;
        font-weight: 700;
    }

    .status-title.cancelled {
        color: var(--verify-red);
    }

    .status-description {
        margin: 5px 0 0;
        color: var(--verify-muted);
        font-size: 11px;
    }

    .verification-card {
        overflow: hidden;
        border: 1px solid rgba(213, 225, 234, .95);
        border-radius: 13px;
        background: rgba(255, 255, 255, .97);
        box-shadow: 0 18px 44px rgba(24, 61, 96, .09);
    }

    .verification-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        min-height: 84px;
        padding: 16px 25px;
        color: #fff;
        background: linear-gradient(105deg, #123b67 0%, #064f91 68%, #0868b8 100%);
    }

    .verification-card-heading {
        display: flex;
        align-items: center;
        min-width: 0;
        gap: 13px;
    }

    .verification-brand-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        width: calc(100% + 96px);
        min-height: 68px;
        margin: 0 0 16px -48px;
        padding: 0;
    }

    .verification-top-row .verification-kicker {
        flex: 0 0 auto;
    }

    .verification-brand-logo {
        display: block;
        width: auto;
        height: 48px;
        max-width: 42%;
        object-fit: contain;
        object-position: center;
    }

    .verification-brand-logo--danantara {
        height: 44px;
    }

    .verification-brand-logo--shs {
        height: 51px;
    }

    .verification-card-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 43px;
        width: 43px;
        height: 43px;
        border: 1px solid rgba(255, 255, 255, .16);
        border-radius: 11px;
        color: #fff;
        background: rgba(255, 255, 255, .12);
        font-size: 20px;
    }

    .verification-card-title {
        margin: 0;
        font-size: 19px;
        font-weight: 700;
    }

    .verification-card-caption {
        margin: 3px 0 0;
        color: rgba(255, 255, 255, .7);
        font-size: 10px;
    }

    .company-logo {
        display: block;
        width: 54px;
        height: 54px;
        object-fit: contain;
    }

    .verification-info {
        padding: 5px 25px 15px;
    }

    .info-row {
        display: grid;
        grid-template-columns: minmax(190px, 250px) 18px minmax(0, 1fr);
        align-items: start;
        gap: 12px;
        min-height: 58px;
        padding: 15px 0;
        border-bottom: 1px solid var(--verify-border);
    }

    .info-row:last-child {
        border-bottom: 0;
    }

    .info-label {
        display: flex;
        align-items: center;
        gap: 9px;
        color: #647892;
        font-size: 13px;
        font-weight: 650;
    }

    .info-label-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 29px;
        width: 29px;
        height: 29px;
        border-radius: 50%;
        color: var(--verify-blue);
        background: var(--verify-blue-soft);
        font-size: 13px;
        font-weight: 700;
    }

    .info-separator {
        color: #8696a9;
        font-weight: 700;
        text-align: center;
    }

    .info-value {
        min-width: 0;
        color: #405a78;
        font-size: 13px;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .value-list {
        display: grid;
        gap: 4px;
        margin: 0;
        padding: 0;
        list-style: none;
        counter-reset: verification-item;
    }

    .value-list li {
        display: grid;
        grid-template-columns: 22px minmax(0, 1fr);
        gap: 4px;
        counter-increment: verification-item;
    }

    .value-list li::before {
        color: var(--verify-blue);
        content: counter(verification-item) ".";
        font-weight: 700;
    }

    .verification-notice,
    .verification-cancelled {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        margin: 22px 0 0;
        padding: 14px 16px;
        border: 1px solid #d7e7f3;
        border-radius: 10px;
        color: var(--verify-blue-dark);
        background: #f1f8fd;
    }

    .verification-cancelled {
        display: block;
        border-color: #f0c6ce;
        color: var(--verify-red);
        background: var(--verify-red-soft);
    }

    .notice-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 30px;
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: #e2f1fb;
        font-size: 15px;
    }

    .notice-title {
        display: block;
        font-size: 12px;
        font-weight: 700;
    }

    .notice-text {
        display: block;
        margin-top: 3px;
        color: var(--verify-muted);
        font-size: 11px;
    }

    .cancelled-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
        margin-top: 12px;
        color: #6f2635;
        font-size: 11px;
        line-height: 1.45;
    }

    .cancelled-grid strong {
        display: block;
        margin-bottom: 3px;
        font-size: 10px;
        letter-spacing: .4px;
        text-transform: uppercase;
    }

    .verification-footer {
        margin-top: 8px;
        padding-top: 8px;
        border-top: 1px solid #dfe8ef;
        color: #020202;
        font-size: 14px;
        line-height: 1.35;
        text-align: center;
        transform: translateY(-15px);
    }

    .verification-footer p {
        margin: 2px 0;
    }

    .corporate-line {
        position: fixed;
        right: 0;
        bottom: 0;
        left: 0;
        z-index: 2;
        height: 3px;
        background: linear-gradient(90deg, #0868b8, #2d8ac4 40%, #78be20);
    }

    @media (max-width: 700px) {
        .verification-page {
            padding: 22px 13px 38px;
        }

        .verification-brand-row {
            width: 100%;
            margin-left: 0;
            padding: 0 3px;
        }

        .verification-top-row {
            width: 100%;
            margin-left: 0;
            gap: 10px;
        }

        .verification-top-row .verification-brand-logo {
            max-width: 31%;
        }

        .verification-card-header {
            align-items: flex-start;
            padding: 17px 18px;
        }

        .verification-card-title {
            font-size: 17px;
        }

        .verification-info {
            padding: 4px 18px 10px;
        }

        .info-row {
            grid-template-columns: 1fr;
            gap: 6px;
            padding: 14px 0;
        }

        .info-separator {
            display: none;
        }

        .info-value {
            padding-left: 38px;
            font-size: 12px;
        }

        .cancelled-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 430px) {
        .verification-card-header {
            gap: 12px;
        }

        .company-logo {
            width: 45px;
            height: 45px;
        }

        .info-value {
            padding-left: 0;
        }
    }

    @media print {
        body {
            background: #fff;
        }

        .verification-page {
            width: 100%;
            padding: 15px;
        }

        .corporate-line {
            display: none;
        }

        .verification-card {
            box-shadow: none;
        }
    }
    html, body {
        overflow-x: hidden;
        max-width: 100%;
    }
    .info-value {
        word-break: break-word;
        overflow-wrap: anywhere;
    }
    @media (max-width: 640px) {
        .verification-page {
            padding: 16px 12px 24px;
            width: 100%;
            box-sizing: border-box;
        }
        .verification-top-row {
            gap: 8px;
            flex-wrap: nowrap;
            justify-content: space-between;
            align-items: center;
        }
        .verification-brand-logo {
            max-height: 26px !important;
            width: auto !important;
            max-width: 28%;
            object-fit: contain;
        }
        .verification-kicker {
            font-size: 9px !important;
            padding: 4px 8px !important;
            white-space: nowrap;
        }
        .sipadi-logo {
            max-height: 62px !important;
            width: auto !important;
        }
        .verification-card {
            border-radius: 12px;
            width: 100%;
            box-sizing: border-box;
        }
        .verification-card-header {
            padding: 14px 16px !important;
        }
        .verification-card-title {
            font-size: 16px !important;
        }
        .verification-info {
            padding: 6px 16px 10px !important;
        }
        .info-row {
            display: flex !important;
            flex-direction: column !important;
            align-items: flex-start !important;
            gap: 4px !important;
            padding: 12px 0 !important;
        }
        .info-separator {
            display: none !important;
        }
        .info-label {
            font-size: 12px !important;
            color: #64748b !important;
            width: 100% !important;
        }
        .info-value {
            font-size: 13.5px !important;
            font-weight: 600 !important;
            color: #0f172a !important;
            padding-left: 34px;
            width: 100% !important;
            box-sizing: border-box;
            word-break: break-word;
            overflow-wrap: anywhere;
        }
        .verification-notice {
            padding: 12px 14px !important;
            font-size: 12px !important;
        }
    }
</style>
