@push('styles')
<style>
/* ============================================================
   CLUSTER CABIN MAINTENANCE LOGIN — Frosted Overlapping Sheet
   Inspired by clean mobile hero + frosted card, adaptive for
   Mobile (HP), Tablet, and Desktop. Scoped under .cl
============================================================ */

.cl {
    --canvas: #131218;
    --sheet-top: rgba(29, 28, 36, 0.84);
    --sheet-mid: rgba(27, 26, 34, 0.95);
    --sheet-solid: #1B1A22;
    --sheet-border: rgba(218, 217, 251, 0.16);
    --sheet-shadow: 0 24px 60px rgba(0, 0, 0, 0.55);
    --sheet-grid: rgba(218, 217, 251, 0.055);
    --orb-a: rgba(91, 127, 255, 0.22);
    --orb-b: rgba(198, 196, 247, 0.12);
    --orb-c: rgba(210, 252, 89, 0.14);
    --ring-bd: rgba(218, 217, 251, 0.08);
    --card-bg: rgba(34, 33, 43, 0.72);
    --card-bd: rgba(218, 217, 251, 0.12);
    --card-shadow: 0 18px 42px -12px rgba(0, 0, 0, 0.42);
    --badge-bg: rgba(91, 127, 255, 0.14);
    --badge-bd: rgba(198, 196, 247, 0.22);
    --badge-txt: #DAD9FB;
    --txt: #F5F5F7;
    --muted: #A09FAB;
    --subtle: #6B6A75;
    --input-bg: rgba(19, 18, 24, 0.78);
    --input-bd: #34333F;
    --input-hover: #525068;
    --blue: #5B7FFF;
    --blue-glow: rgba(91, 127, 255, 0.20);
    --lavender: #DAD9FB;
    --cta-bg: #D2FC59;
    --cta-bg-hover: #C6F347;
    --cta-txt: #17161B;
    --cta-arrow-bg: #17161B;
    --cta-arrow-txt: #D2FC59;
    --cta-shadow: 0 10px 26px rgba(210, 252, 89, 0.22);
    --red: #FF7B7B;
    --note-bg: rgba(91, 127, 255, 0.11);
    --note-bd: rgba(91, 127, 255, 0.24);
    --note-txt: #C8D4FF;
    --skel-a: #2C2B33;
    --skel-b: #3A3945;

    min-height: 100vh;
    min-height: 100svh;
    width: 100%;
    display: flex;
    flex-direction: column;
    background-color: var(--canvas);
    background-image:
        radial-gradient(circle at 14% 18%, var(--orb-a) 0%, transparent 42%),
        radial-gradient(circle at 88% 14%, var(--orb-b) 0%, transparent 38%),
        radial-gradient(circle at 82% 86%, var(--orb-c) 0%, transparent 40%),
        radial-gradient(var(--sheet-grid) 1px, transparent 1px);
    background-size: 100% 100%, 100% 100%, 100% 100%, 24px 24px;
    color: var(--txt);
    font-family: 'Helvetica Neue', Helvetica, Arial, -apple-system, BlinkMacSystemFont, sans-serif;
    line-height: 1.55;
    position: relative;
    overflow-x: hidden;
}

/* --- LIGHT MODE (FocusFlow Calibrated Porcelain, Periwinkle, Cobalt & Soft Lime) --- */
html.cl-light .cl {
    --canvas: #E8ECF6;
    --sheet-top: rgba(247, 248, 253, 0.90);
    --sheet-mid: rgba(247, 248, 253, 0.96);
    --sheet-solid: #F7F8FD;
    --sheet-border: #FFFFFF;
    --sheet-shadow: 0 24px 64px rgba(37, 41, 67, 0.12), 0 4px 16px rgba(37, 41, 67, 0.05);
    --sheet-grid: rgba(55, 96, 249, 0.07);
    --orb-a: rgba(55, 96, 249, 0.14);
    --orb-b: rgba(198, 196, 247, 0.30);
    --orb-c: rgba(204, 249, 82, 0.22);
    --ring-bd: rgba(55, 96, 249, 0.11);
    --card-bg: #FFFFFF;
    --card-bd: #E5E8F4;
    --card-shadow: 0 20px 44px -14px rgba(37, 41, 67, 0.09), 0 2px 10px -2px rgba(37, 41, 67, 0.04);
    --badge-bg: #EDEFFC;
    --badge-bd: #D5DAF5;
    --badge-txt: #3760F9;
    --txt: #17161B;
    --muted: #5E6484;
    --subtle: #848AA8;
    --input-bg: #F6F7FC;
    --input-bd: #DFE3F2;
    --input-hover: #3760F9;
    --blue: #3760F9;
    --blue-glow: rgba(55, 96, 249, 0.16);
    --lavender: #38366B;
    --cta-bg: #17161B;
    --cta-bg-hover: #26252E;
    --cta-txt: #FFFFFF;
    --cta-arrow-bg: #CCF952;
    --cta-arrow-txt: #17161B;
    --cta-shadow: 0 12px 28px rgba(23, 22, 27, 0.18);
    --red: #dc2626;
    --note-bg: #F1F3FD;
    --note-bd: #DCE1F7;
    --note-txt: #323062;
    --skel-a: #E8ECF6;
    --skel-b: #F4F6FC;
}

/* --- Theme Toggle Button --- */
.cl-theme {
    position: fixed;
    top: 1rem;
    right: 1rem;
    z-index: 40;
    width: 2.5rem;
    height: 2.5rem;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.22);
    background: rgba(23, 22, 27, 0.45);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    color: #F5F5F7;
    cursor: pointer;
    padding: 0;
    transition: transform .18s ease, background .2s ease, border-color .2s ease;
}
.cl-theme:hover {
    transform: translateY(-1px);
    background: rgba(23, 22, 27, 0.68);
    border-color: rgba(255, 255, 255, 0.45);
}
@media (min-width: 640px) {
    html.cl-light .cl .cl-theme {
        background: rgba(255, 255, 255, 0.85);
        border-color: #DEE0ED;
        color: #17161B;
        box-shadow: 0 4px 12px rgba(37, 41, 67, 0.08);
    }
    html.cl-light .cl .cl-theme:hover {
        background: #FFFFFF;
        border-color: #3760F9;
    }
}

/* --- Outer Stage (Mobile Full-Bleed -> Tablet Card -> Desktop Split Showcase) --- */
.cl-stage {
    width: 100%;
    min-height: 100vh;
    min-height: 100svh;
    display: flex;
    flex-direction: column;
}

.cl-shell {
    width: 100%;
    min-height: 100vh;
    min-height: 100svh;
    display: flex;
    flex-direction: column;
    position: relative;
}

/* --- Visual Hero Panel (Cabin Photo) --- */
.cl-visual {
    position: relative;
    width: 100%;
    height: clamp(12.5rem, 32svh, 19rem);
    min-height: 12.5rem;
    max-height: 19rem;
    background-color: #0D1628;
    background-size: cover;
    background-position: center 42%;
    overflow: hidden;
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 1.25rem 1.35rem 3.5rem;
}
.cl-visual::before {
    content: '';
    position: absolute;
    inset: 0;
    z-index: 0;
    background: linear-gradient(
        180deg,
        rgba(10, 14, 26, 0.62) 0%,
        rgba(12, 18, 34, 0.24) 48%,
        rgba(12, 18, 34, 0.52) 100%
    );
}
/* Subtle atmospheric glow near overlap edge (echoing reference glow) */
.cl-visual::after {
    content: '';
    position: absolute;
    left: 50%;
    bottom: -2.2rem;
    transform: translateX(-50%);
    width: 13rem;
    height: 6.5rem;
    border-radius: 999px;
    background: radial-gradient(circle, rgba(91, 127, 255, 0.58) 0%, rgba(218, 217, 251, 0.14) 55%, transparent 75%);
    filter: blur(18px);
    z-index: 1;
    pointer-events: none;
}

.cl-visual-top,
.cl-visual-body,
.cl-visual-foot {
    position: relative;
    z-index: 2;
}

/* Brand inside visual */
.cl-brand {
    display: flex;
    align-items: center;
    gap: 0.7rem;
}
.cl-brand-logo {
    width: 2.5rem;
    height: 2.5rem;
    border-radius: 0.75rem;
    background: rgba(255, 255, 255, 0.12);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    padding: 0.3rem;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.cl-brand-logo img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    display: block;
}
.cl-brand-name {
    font-family: 'Montserrat', 'Helvetica Neue', Helvetica, Arial, sans-serif;
    font-size: 0.9rem;
    font-weight: 700;
    color: #FFFFFF;
    letter-spacing: -0.015em;
    line-height: 1.2;
}
.cl-brand-sub {
    font-size: 0.7rem;
    color: rgba(245, 245, 247, 0.78);
    font-weight: 400;
    margin-top: 0.1rem;
}

/* Hero Copy (Desktop visible, compact on mobile) */
.cl-visual-body {
    display: none;
}
.cl-visual-foot {
    display: none;
}

/* --- Frosted Overlapping Login Sheet with FocusFlow Atmospheric Accents --- */
.cl-sheet {
    position: relative;
    z-index: 3;
    flex: 1;
    margin-top: -2.35rem;
    border-radius: 2.1rem 2.1rem 0 0;
    background-color: var(--sheet-solid);
    background-image:
        radial-gradient(circle at 92% 10%, var(--orb-a) 0%, transparent 45%),
        radial-gradient(circle at 12% 88%, var(--orb-c) 0%, transparent 46%),
        radial-gradient(circle at 78% 76%, var(--orb-b) 0%, transparent 48%),
        radial-gradient(var(--sheet-grid) 1px, transparent 1px),
        linear-gradient(180deg, var(--sheet-top) 0%, var(--sheet-mid) 24%, var(--sheet-solid) 100%);
    background-size: 100% 100%, 100% 100%, 100% 100%, 22px 22px, 100% 100%;
    backdrop-filter: blur(24px);
    -webkit-backdrop-filter: blur(24px);
    border-top: 1px solid var(--sheet-border);
    box-shadow: 0 -10px 32px rgba(0, 0, 0, 0.16);
    padding: 1.1rem 1.35rem 1.85rem;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    overflow: hidden;
    overflow: clip;
    animation: clRise .4s cubic-bezier(.16, 1, .3, 1) both;
}
.cl-sheet::before {
    content: '';
    position: absolute;
    top: -5.5rem;
    right: -4.5rem;
    width: 17rem;
    height: 17rem;
    border-radius: 999px;
    background: radial-gradient(circle, var(--orb-b) 0%, var(--orb-a) 45%, transparent 72%);
    filter: blur(26px);
    pointer-events: none;
    z-index: 0;
}
.cl-sheet::after {
    content: '';
    position: absolute;
    bottom: -5rem;
    left: -4rem;
    width: 15rem;
    height: 15rem;
    border-radius: 999px;
    background: radial-gradient(circle, var(--orb-c) 0%, var(--orb-b) 48%, transparent 74%);
    filter: blur(28px);
    pointer-events: none;
    z-index: 0;
}
.cl-sheet > * {
    position: relative;
    z-index: 1;
}

/* Decorative Concentric FocusFlow Orbital Rings inside Sheet */
.cl-sheet-rings {
    position: absolute;
    top: -3.5rem;
    right: -3.5rem;
    width: 15.5rem;
    height: 15.5rem;
    border-radius: 999px;
    border: 1px solid var(--ring-bd);
    pointer-events: none;
    z-index: 0;
}
.cl-sheet-rings::before {
    content: '';
    position: absolute;
    inset: 2.1rem;
    border-radius: 999px;
    border: 1px dashed var(--ring-bd);
}
.cl-sheet-rings::after {
    content: '';
    position: absolute;
    inset: 4.2rem;
    border-radius: 999px;
    background: radial-gradient(circle, var(--orb-a) 0%, transparent 70%);
}

@keyframes clRise {
    from { opacity: 0; transform: translateY(14px); }
    to   { opacity: 1; transform: translateY(0); }
}

/* Handle dots (signature detail from reference mockup) */
.cl-handle {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
    margin-bottom: 1.25rem;
}
.cl-handle-bar {
    width: 1.85rem;
    height: 0.25rem;
    border-radius: 999px;
    background: var(--muted);
    opacity: 0.45;
}
.cl-handle-dot {
    width: 0.25rem;
    height: 0.25rem;
    border-radius: 999px;
    background: var(--muted);
    opacity: 0.22;
}

.cl-sheet-inner {
    width: 100%;
    max-width: 24.5rem;
    margin: 0 auto;
    position: relative;
}

/* FocusFlow Bento Card Container inside Sheet */
.cl-card-box {
    background: var(--card-bg);
    border: 1px solid var(--card-bd);
    border-radius: 1.65rem;
    padding: clamp(1.25rem, 2.2vw, 1.75rem);
    box-shadow: var(--card-shadow);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    position: relative;
}

/* FocusFlow Header Pill Badge */
.cl-hdr-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.42rem;
    padding: 0.26rem 0.72rem;
    border-radius: 999px;
    background: var(--badge-bg);
    border: 1px solid var(--badge-bd);
    color: var(--badge-txt);
    font-family: 'Montserrat', 'Helvetica Neue', Helvetica, Arial, sans-serif;
    font-size: 0.65rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    margin-bottom: 0.85rem;
}
.cl-hdr-badge-dot {
    width: 0.42rem;
    height: 0.42rem;
    border-radius: 999px;
    background: #5B7FFF;
    box-shadow: 0 0 0 2px rgba(91, 127, 255, 0.28);
}

/* Sheet Heading */
.cl-hdr {
    margin-bottom: 1.4rem;
}
.cl-hdr-t {
    font-family: 'Montserrat', 'Helvetica Neue', Helvetica, Arial, sans-serif;
    font-size: clamp(1.42rem, 1.8vw, 1.65rem);
    font-weight: 700;
    color: var(--txt);
    letter-spacing: -0.025em;
    line-height: 1.22;
    margin: 0;
}
.cl-hdr-s {
    font-size: 0.84rem;
    color: var(--muted);
    margin: 0.35rem 0 0;
    line-height: 1.55;
    font-weight: 400;
}

/* Form */
.cl-form {
    display: flex;
    flex-direction: column;
    gap: 1.1rem;
    position: relative;
}
.cl-fld {
    display: flex;
    flex-direction: column;
    gap: 0.42rem;
}
.cl-lbl-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 0.35rem;
}
.cl-lbl {
    font-size: 0.78rem;
    font-weight: 600;
    color: var(--muted);
    letter-spacing: 0.01em;
}
.cl-forgot {
    font-size: 0.73rem;
    color: var(--subtle);
    font-weight: 500;
}

/* Pill Input Wrapper (matching reference rounded pill fields) */
.cl-iw {
    position: relative;
    display: flex;
    align-items: center;
    height: 3.1rem;
    background: var(--input-bg);
    border: 1px solid var(--input-bd);
    border-radius: 999px;
    overflow: hidden;
    transition: border-color .2s ease, box-shadow .2s ease, background .2s ease;
}
.cl-iw:hover {
    border-color: var(--input-hover);
}
.cl-iw.f {
    border-color: var(--blue) !important;
    box-shadow: 0 0 0 3.5px var(--blue-glow) !important;
}
.cl-iw-ic {
    position: absolute;
    left: 1.05rem;
    display: flex;
    align-items: center;
    pointer-events: none;
    color: var(--subtle);
    transition: color .2s ease;
    z-index: 2;
}
.cl-iw.f .cl-iw-ic {
    color: var(--blue);
}
.cl-inp {
    width: 100%;
    height: 100%;
    margin: 0;
    background: transparent !important;
    border: none !important;
    outline: none !important;
    border-radius: inherit;
    padding: 0 1.2rem 0 2.75rem;
    font-size: 0.88rem;
    font-family: inherit;
    color: var(--txt);
    font-weight: 500;
    -webkit-appearance: none;
    appearance: none;
    box-shadow: none !important;
    --tw-ring-shadow: none !important;
    z-index: 1;
}
#clPw .cl-inp {
    padding-right: 3rem;
}
.cl-inp::placeholder {
    color: var(--subtle);
    font-weight: 400;
}
@media (hover: none) and (pointer: coarse), (max-width: 859px) {
    .cl-inp { font-size: 16px; }
}

/* Autofill */
.cl-inp:-webkit-autofill,
.cl-inp:-webkit-autofill:hover,
.cl-inp:-webkit-autofill:focus,
.cl-inp:-webkit-autofill:active {
    -webkit-box-shadow: 0 0 0 1000px var(--sheet-solid) inset !important;
    -webkit-text-fill-color: var(--txt) !important;
    caret-color: var(--txt) !important;
    transition: background-color 99999s ease-in-out 0s !important;
    border-radius: inherit !important;
}

/* Password Eye Button */
.cl-eye {
    position: absolute;
    right: 0.7rem;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 2rem;
    height: 2rem;
    border: none;
    background: transparent;
    cursor: pointer;
    color: var(--subtle);
    border-radius: 999px;
    transition: color .15s ease, background .15s ease;
    padding: 0;
    z-index: 2;
}
.cl-eye:hover {
    color: var(--txt);
    background: rgba(148, 163, 184, 0.12);
}

/* Validation Error */
.cl-err {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0 0.4rem;
    color: var(--red);
    font-size: 0.76rem;
    font-weight: 500;
}

/* Pill CTA Button with FocusFlow Soft Lime Circular Arrow Accent */
.cl-btn {
    position: relative;
    width: 100%;
    height: 3.2rem;
    margin-top: 0.45rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 0 3.25rem 0 1.5rem;
    background: var(--cta-bg);
    color: var(--cta-txt);
    font-family: 'Montserrat', 'Helvetica Neue', Helvetica, Arial, sans-serif;
    font-size: 0.88rem;
    font-weight: 700;
    letter-spacing: 0.01em;
    border: none;
    border-radius: 999px;
    cursor: pointer;
    box-shadow: var(--cta-shadow);
    transition: background .18s ease, transform .18s cubic-bezier(.22, 1, .36, 1), box-shadow .18s ease;
}
.cl-btn-arrow {
    position: absolute;
    right: 0.42rem;
    top: 50%;
    transform: translateY(-50%);
    width: 2.36rem;
    height: 2.36rem;
    border-radius: 999px;
    background: var(--cta-arrow-bg);
    color: var(--cta-arrow-txt);
    display: flex;
    align-items: center;
    justify-content: center;
    transition: transform .2s cubic-bezier(.22, 1, .36, 1);
}
.cl-btn:hover {
    background: var(--cta-bg-hover);
    transform: translateY(-1px);
}
.cl-btn:hover .cl-btn-arrow {
    transform: translateY(-50%) translateX(2px);
}
.cl-btn:active {
    transform: translateY(0);
}
.cl-btn:disabled {
    opacity: 0.85;
    cursor: wait;
}

/* Field error highlight & subtle horizontal shake */
@keyframes clFieldShake {
    0%, 100% { transform: translateX(0); }
    20%, 60% { transform: translateX(-5px); }
    40%, 80% { transform: translateX(5px); }
}
.cl-iw.is-error {
    border-color: var(--red) !important;
    box-shadow: 0 0 0 3.5px rgba(255, 123, 123, 0.18) !important;
    animation: clFieldShake 0.32s ease;
}
.cl-iw.is-error .cl-iw-ic {
    color: var(--red) !important;
}

/* Instant top-edge card progress bar during login request */
.cl-card-box {
    overflow: hidden;
}
.cl-card-progress {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, transparent 0%, #5B7FFF 40%, #DAD9FB 65%, #D2FC59 85%, transparent 100%);
    background-size: 200% 100%;
    animation: clCardProgressSlide 1.05s ease-in-out infinite;
    z-index: 5;
}
@keyframes clCardProgressSlide {
    0%   { background-position: 100% 0; }
    100% { background-position: -100% 0; }
}

/* Inline button loading spinner */
@keyframes clSpin {
    from { transform: rotate(0deg); }
    to   { transform: rotate(360deg); }
}
.cl-btn-loading {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
}
.cl-spinner {
    width: 1rem;
    height: 1rem;
    animation: clSpin 0.75s linear infinite;
    display: block;
}

/* Smooth Login -> Dashboard Launch Transition */
.cl-stage {
    transition: opacity 0.28s ease, transform 0.34s cubic-bezier(.16, 1, .3, 1);
}
.cl-stage.cl-leaving {
    opacity: 0;
    transform: scale(0.975);
    pointer-events: none;
}
.cl-launch {
    position: fixed;
    inset: 0;
    z-index: 90;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1.5rem;
    background-color: var(--canvas);
    background-image:
        radial-gradient(circle at 20% 25%, var(--orb-a) 0%, transparent 45%),
        radial-gradient(circle at 80% 20%, var(--orb-b) 0%, transparent 42%),
        radial-gradient(circle at 75% 82%, var(--orb-c) 0%, transparent 46%),
        radial-gradient(var(--sheet-grid) 1px, transparent 1px);
    background-size: 100% 100%, 100% 100%, 100% 100%, 24px 24px;
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
    transition: opacity 0.3s cubic-bezier(.16, 1, .3, 1), visibility 0.3s ease;
}
.cl-launch.is-active {
    opacity: 1;
    visibility: visible;
    pointer-events: auto;
}
.cl-launch-card {
    width: 100%;
    max-width: 21rem;
    padding: 2rem 1.75rem;
    border-radius: 1.75rem;
    background: var(--card-bg);
    border: 1px solid var(--card-bd);
    box-shadow: var(--sheet-shadow);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    text-align: center;
    transform: translateY(14px) scale(0.96);
    opacity: 0;
    transition: transform 0.36s cubic-bezier(.16, 1, .3, 1), opacity 0.28s ease;
}
.cl-launch.is-active .cl-launch-card {
    transform: translateY(0) scale(1);
    opacity: 1;
}
.cl-launch-brand {
    width: 3rem;
    height: 3rem;
    margin: 0 auto 1rem;
    border-radius: 0.9rem;
    background: rgba(53, 91, 245, 0.14);
    border: 1px solid var(--badge-bd);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0.45rem;
}
.cl-launch-brand img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    display: block;
}
.cl-launch-check {
    width: 3.1rem;
    height: 3.1rem;
    margin: 0 auto 0.9rem;
    display: block;
}
.cl-launch-ring {
    fill: rgba(91, 127, 255, 0.14);
    stroke: #5B7FFF;
    stroke-width: 2.5;
    stroke-dasharray: 150;
    stroke-dashoffset: 150;
}
.cl-launch-tick {
    fill: none;
    stroke: #17161B;
    stroke-width: 3.2;
    stroke-linecap: round;
    stroke-linejoin: round;
    stroke-dasharray: 42;
    stroke-dashoffset: 42;
}
html:not(.cl-light) .cl-launch-ring {
    fill: rgba(210, 252, 89, 0.16);
    stroke: #D2FC59;
}
html:not(.cl-light) .cl-launch-tick {
    stroke: #D2FC59;
}
@keyframes clDrawStroke {
    to { stroke-dashoffset: 0; }
}
@keyframes clLaunchBar {
    from { width: 12%; }
    to   { width: 100%; }
}
.cl-launch.is-active .cl-launch-ring {
    animation: clDrawStroke 0.34s cubic-bezier(.16, 1, .3, 1) forwards;
}
.cl-launch.is-active .cl-launch-tick {
    animation: clDrawStroke 0.26s cubic-bezier(.16, 1, .3, 1) 0.14s forwards;
}
.cl-launch-title {
    font-family: 'Montserrat', 'Helvetica Neue', Helvetica, Arial, sans-serif;
    font-size: 1.15rem;
    font-weight: 700;
    color: var(--txt);
    margin: 0 0 0.25rem;
    letter-spacing: -0.02em;
}
.cl-launch-sub {
    font-size: 0.82rem;
    color: var(--muted);
    margin: 0 0 1.25rem;
}
.cl-launch-track {
    width: 100%;
    height: 4px;
    border-radius: 999px;
    background: var(--input-bd);
    overflow: hidden;
}
.cl-launch-progress {
    height: 100%;
    width: 12%;
    border-radius: 999px;
    background: linear-gradient(90deg, #5B7FFF 0%, #DAD9FB 60%, #D2FC59 100%);
}
.cl-launch.is-active .cl-launch-progress {
    animation: clLaunchBar 0.48s cubic-bezier(.16, 1, .3, 1) forwards;
}

/* Theme toggle icon synced strictly via html.cl-light (immune to Livewire morphs) */
#clSun { display: block !important; }
#clMoon { display: none !important; }
html.cl-light #clSun { display: none !important; }
html.cl-light #clMoon { display: block !important; }

/* First-Login Info Note */
.cl-note {
    margin-top: 1.25rem;
    padding: 0.75rem 0.95rem;
    border-radius: 1rem;
    background: var(--note-bg);
    border: 1px solid var(--note-bd);
    display: flex;
    align-items: flex-start;
    gap: 0.55rem;
    color: var(--note-txt);
}
.cl-note p {
    margin: 0;
    font-size: 0.75rem;
    line-height: 1.5;
}

/* Footer */
.cl-pw {
    margin-top: 1.35rem;
    text-align: center;
    font-size: 0.72rem;
    color: var(--subtle);
}
.cl-pw strong {
    color: var(--muted);
    font-weight: 600;
}

/* ============================================================
   SMALL PHONES (<= 380px): Compact Fluid Spacing & Zero Clipping
============================================================ */
@media (max-width: 380px) {
    .cl-visual {
        height: clamp(10.5rem, 26svh, 13.5rem);
        min-height: 10.5rem;
        padding: 1rem 1.05rem 2.65rem;
    }
    .cl-brand-logo {
        width: 2.2rem;
        height: 2.2rem;
    }
    .cl-brand-name {
        font-size: 0.82rem;
    }
    .cl-sheet {
        padding: 0.9rem 1rem calc(1.25rem + env(safe-area-inset-bottom, 0px));
        border-radius: 1.75rem 1.75rem 0 0;
    }
    .cl-card-box {
        padding: 1.1rem;
        border-radius: 1.35rem;
    }
    .cl-handle {
        margin-bottom: 0.95rem;
    }
    .cl-hdr {
        margin-bottom: 1.1rem;
    }
    .cl-hdr-t {
        font-size: 1.3rem;
    }
    .cl-hdr-s {
        font-size: 0.79rem;
    }
    .cl-form {
        gap: 0.9rem;
    }
    .cl-lbl-row {
        flex-wrap: wrap;
        gap: 0.25rem;
    }
    .cl-iw,
    .cl-btn {
        height: 2.9rem;
    }
    .cl-btn-arrow {
        width: 2.15rem;
        height: 2.15rem;
    }
    .cl-note {
        margin-top: 1rem;
        padding: 0.65rem 0.8rem;
    }
}

/* ============================================================
   MOBILE LANDSCAPE (True landscape phones only — min-width 560px)
   Avoids triggering on portrait phones when the virtual keyboard shrinks height
============================================================ */
@media (min-width: 560px) and (max-width: 859px) and (max-height: 560px) and (orientation: landscape) {
    .cl-stage {
        padding: 0;
    }
    .cl-shell {
        flex-direction: row;
        min-height: 100svh;
        border-radius: 0;
        max-width: 100%;
    }
    .cl-visual {
        width: 38%;
        height: auto;
        min-height: 100svh;
        max-height: none;
        padding: 1rem 1.5rem 1rem 1.15rem;
    }
    .cl-sheet {
        width: 65%;
        margin-top: 0;
        margin-left: -1.35rem;
        border-radius: 1.65rem 0 0 1.65rem;
        border-top: none;
        border-left: 1px solid var(--sheet-border);
        padding: 0.85rem 1.25rem;
        justify-content: center;
    }
    .cl-card-box {
        padding: 1rem 1.15rem;
    }
    .cl-handle {
        display: none;
    }
    .cl-hdr {
        margin-bottom: 0.75rem;
    }
    .cl-hdr-t {
        font-size: 1.2rem;
    }
    .cl-form {
        gap: 0.7rem;
    }
    .cl-iw,
    .cl-btn {
        height: 2.65rem;
    }
    .cl-btn-arrow {
        width: 1.95rem;
        height: 1.95rem;
    }
    .cl-note {
        margin-top: 0.7rem;
        padding: 0.5rem 0.75rem;
    }
    .cl-pw {
        margin-top: 0.65rem;
    }
}

/* ============================================================
   TABLET PORTRAIT (640px – 859px): Centered Elevated Showcase Card
   Sitting over the FocusFlow Ambient Mesh & Architectural Grid Canvas
============================================================ */
@media (min-width: 640px) and (min-height: 561px) {
    .cl-stage {
        align-items: center;
        justify-content: center;
        padding: clamp(1.25rem, 3vw, 2.25rem) clamp(1rem, 2.5vw, 1.75rem);
    }
    .cl-shell {
        width: 100%;
        max-width: min(31rem, 92vw);
        min-height: auto;
        border-radius: 2.25rem;
        overflow: hidden;
        background: var(--sheet-solid);
        box-shadow: var(--sheet-shadow);
        border: 1px solid var(--sheet-border);
    }
    .cl-visual {
        height: clamp(14.5rem, 28dvh, 17rem);
        max-height: none;
        padding: 1.5rem 1.75rem 3.5rem;
    }
    .cl-sheet {
        padding: 1.2rem 2rem 1.85rem;
    }
    .cl-sheet-inner {
        max-width: 25rem;
    }
}

/* ============================================================
   TABLET LANDSCAPE, LAPTOP & DESKTOP (>= 860px):
   FULL-SCREEN FLEXIBLE SPLIT SHOWCASE (100vw x 100dvh)
   With Overlapping Frosted-Glass Accented Sheet
============================================================ */
@media (min-width: 860px) {
    .cl-stage {
        align-items: stretch;
        justify-content: stretch;
        padding: 0;
    }
    .cl-shell {
        width: 100%;
        max-width: 100%;
        min-height: 100vh;
        min-height: 100dvh;
        flex-direction: row;
        border-radius: 0;
        overflow: hidden;
        background: #0D1628;
        box-shadow: none;
        border: none;
    }
    .cl-visual {
        width: 56%;
        height: auto;
        min-height: 100vh;
        min-height: 100dvh;
        max-height: none;
        padding: clamp(2rem, 4.2vh, 3.5rem) clamp(4.75rem, 6vw, 7rem) clamp(2rem, 4.2vh, 3.25rem) clamp(2.25rem, 4.5vw, 4.75rem);
        background-position: center center;
    }
    .cl-visual::before {
        background:
            radial-gradient(circle at 18% 22%, rgba(53, 91, 245, 0.34) 0%, transparent 48%),
            radial-gradient(circle at 75% 82%, rgba(210, 252, 89, 0.14) 0%, transparent 44%),
            linear-gradient(
                160deg,
                rgba(9, 13, 25, 0.76) 0%,
                rgba(12, 18, 34, 0.36) 48%,
                rgba(9, 13, 25, 0.84) 100%
            );
    }
    .cl-visual::after {
        left: auto;
        right: -1.5rem;
        top: 50%;
        bottom: auto;
        transform: translateY(-50%);
        width: 10rem;
        height: 22rem;
    }
    .cl-brand-logo {
        width: 2.85rem;
        height: 2.85rem;
        border-radius: 0.9rem;
    }
    .cl-brand-name {
        font-size: clamp(0.96rem, 1.1vw, 1.08rem);
    }
    .cl-brand-sub {
        font-size: 0.76rem;
    }
    .cl-visual-body {
        display: flex;
        flex-direction: column;
        justify-content: center;
        flex: 1;
        padding: clamp(1.5rem, 3vh, 2.75rem) 0;
        max-width: 34rem;
    }
    .cl-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        width: fit-content;
        padding: 0.38rem 0.95rem;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.11);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.20);
        color: #E4E3FC;
        font-family: 'Montserrat', 'Helvetica Neue', Helvetica, Arial, sans-serif;
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        margin-bottom: 1.25rem;
    }
    .cl-pill-dot {
        width: 7px;
        height: 7px;
        border-radius: 999px;
        background: #D2FC59;
        box-shadow: 0 0 10px rgba(210, 252, 89, 0.85);
    }
    .cl-h1 {
        font-family: 'Montserrat', 'Helvetica Neue', Helvetica, Arial, sans-serif;
        font-size: clamp(2rem, 3.1vw, 2.95rem);
        font-weight: 700;
        color: #FFFFFF;
        line-height: 1.16;
        letter-spacing: -0.028em;
        margin: 0 0 1rem;
    }
    .cl-h1 span {
        color: #D2FC59;
    }
    .cl-hero-p {
        color: rgba(245, 245, 247, 0.82);
        font-size: clamp(0.88rem, 1.05vw, 0.98rem);
        line-height: 1.66;
        max-width: 28rem;
        margin: 0 0 2rem;
    }
    .cl-stats {
        display: flex;
        align-items: stretch;
        gap: clamp(0.75rem, 1.3vw, 1.15rem);
        flex-wrap: wrap;
    }
    .cl-stats > div:not(.cl-sd) {
        background: rgba(255, 255, 255, 0.09);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.16);
        border-radius: 1.1rem;
        padding: 0.75rem 1.15rem;
        min-width: 6.25rem;
    }
    .cl-sd {
        display: none;
    }
    .cl-sn {
        font-family: 'Montserrat', 'Helvetica Neue', Helvetica, Arial, sans-serif;
        font-size: clamp(1.15rem, 1.5vw, 1.4rem);
        font-weight: 700;
        color: #FFFFFF;
        line-height: 1.15;
    }
    .cl-sl {
        font-size: 0.66rem;
        color: rgba(245, 245, 247, 0.74);
        text-transform: uppercase;
        letter-spacing: 0.06em;
        margin-top: 0.22rem;
    }
    .cl-visual-foot {
        display: block;
        font-size: 0.73rem;
        color: rgba(245, 245, 247, 0.60);
    }

    .cl-sheet {
        width: calc(44% + 3.25rem);
        min-height: 100vh;
        min-height: 100dvh;
        margin-top: 0;
        margin-left: -3.25rem;
        border-radius: 2.85rem 0 0 2.85rem;
        border-top: none;
        border-left: 1px solid var(--sheet-border);
        box-shadow: -20px 0 54px rgba(10, 14, 26, 0.26);
        padding: clamp(2rem, 4.2vh, 3.5rem) clamp(2rem, 3.8vw, 3.75rem);
        justify-content: center;
    }
    .cl-sheet-inner {
        max-width: min(26.5rem, 100%);
    }
    .cl-handle {
        display: none;
    }
    .cl-pw {
        margin-top: 1.5rem;
    }
}

/* ============================================================
   LARGE DESKTOP & ULTRAWIDE (>= 1440px)
============================================================ */
@media (min-width: 1440px) {
    .cl-visual {
        width: 58%;
        padding-left: clamp(3.5rem, 5.5vw, 6.25rem);
    }
    .cl-sheet {
        width: calc(42% + 3.5rem);
        margin-left: -3.5rem;
        border-radius: 3.25rem 0 0 3.25rem;
    }
    .cl-sheet-inner {
        max-width: 27.5rem;
    }
    .cl-card-box {
        padding: 2rem 2.1rem;
    }
}

/* Short Laptop Screens (>= 860px wide but height <= 700px) */
@media (min-width: 860px) and (max-height: 700px) {
    .cl-visual {
        padding-top: 1.35rem;
        padding-bottom: 1.35rem;
    }
    .cl-visual-body {
        padding: 0.75rem 0;
    }
    .cl-h1 {
        font-size: clamp(1.65rem, 2.4vw, 2.15rem);
        margin-bottom: 0.65rem;
    }
    .cl-hero-p {
        margin-bottom: 1.25rem;
    }
    .cl-sheet {
        padding-top: 1.25rem;
        padding-bottom: 1.25rem;
    }
    .cl-card-box {
        padding: 1.25rem 1.45rem;
    }
    .cl-hdr {
        margin-bottom: 1rem;
    }
    .cl-form {
        gap: 0.85rem;
    }
    .cl-note {
        margin-top: 0.95rem;
    }
    .cl-pw {
        margin-top: 1rem;
    }
}

/* Zero-delay Instant Theme Switch + Fluid Motion on Login */
.cl.cl-no-trans,
.cl.cl-no-trans *,
.cl.cl-no-trans *::before,
.cl.cl-no-trans *::after {
    transition: none !important;
    transition-duration: 0s !important;
}

@keyframes clThemeIconPop {
    0%   { opacity: 0; transform: scale(.6) rotate(-42deg); }
    65%  { opacity: 1; transform: scale(1.1) rotate(6deg); }
    100% { opacity: 1; transform: scale(1) rotate(0deg); }
}
.cl-icon-pop {
    animation: clThemeIconPop .26s cubic-bezier(.16, 1, .3, 1) both !important;
}

@keyframes clEnterUp {
    from { opacity: 0; transform: translate3d(0, 14px, 0); }
    to   { opacity: 1; transform: translate3d(0, 0, 0); }
}
@keyframes clOrbDriftA {
    0%, 100% { transform: translate3d(0, 0, 0) scale(1); }
    50%      { transform: translate3d(-14px, 12px, 0) scale(1.06); }
}
@keyframes clOrbDriftB {
    0%, 100% { transform: translate3d(0, 0, 0) scale(1); }
    50%      { transform: translate3d(16px, -14px, 0) scale(1.05); }
}
@keyframes clRingFloat {
    0%, 100% { transform: translate3d(0, 0, 0) rotate(0deg); }
    50%      { transform: translate3d(-6px, 6px, 0) rotate(8deg); }
}
.cl-sheet::before {
    animation: clOrbDriftA 22s ease-in-out infinite;
    will-change: transform;
}
.cl-sheet::after {
    animation: clOrbDriftB 26s ease-in-out infinite;
    will-change: transform;
}
.cl-sheet-rings {
    animation: clRingFloat 24s ease-in-out infinite;
    will-change: transform;
}
.cl-visual-body {
    animation: clEnterUp .4s cubic-bezier(.16, 1, .3, 1) both;
}
.cl-card-box {
    animation: clEnterUp .38s cubic-bezier(.16, 1, .3, 1) .06s both;
}

/* Interactive transitions only (theme flip uses .cl-no-trans for 0ms instant switch) */
.cl-iw {
    transition: border-color .16s ease, box-shadow .18s ease, background-color .16s ease;
}
.cl-theme {
    transition: transform .16s cubic-bezier(.16, 1, .3, 1), border-color .16s ease, background-color .16s ease;
}
.cl-theme:active {
    transform: scale(.92);
}

@media (prefers-reduced-motion: reduce) {
    .cl-sheet::before,
    .cl-sheet::after,
    .cl-sheet-rings,
    .cl-visual-body,
    .cl-card-box,
    .cl-spinner,
    .cl-launch.is-active .cl-launch-ring,
    .cl-launch.is-active .cl-launch-tick,
    .cl-launch.is-active .cl-launch-progress {
        animation: none !important;
    }
    .cl-stage,
    .cl-launch,
    .cl-launch-card {
        transition: none !important;
    }
}
</style>
@endpush

<div class="cl" id="clRoot">
    {{-- Theme Toggle --}}
    <button type="button" class="cl-theme" aria-label="Toggle theme" wire:ignore onclick="clToggle()">
        <svg id="clSun" style="width:1.05rem;height:1.05rem;display:block" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.25a.75.75 0 01.75.75v2.25a.75.75 0 01-1.5 0V3a.75.75 0 01.75-.75zM7.5 12a4.5 4.5 0 119 0 4.5 4.5 0 01-9 0zM18.894 6.166a.75.75 0 00-1.06-1.06l-1.591 1.59a.75.75 0 101.06 1.061l1.591-1.59zM21.75 12a.75.75 0 01-.75.75h-2.25a.75.75 0 010-1.5H21a.75.75 0 01.75.75zM17.834 18.894a.75.75 0 001.06-1.06l-1.59-1.591a.75.75 0 10-1.061 1.06l1.59 1.591zM12 18a.75.75 0 01.75.75V21a.75.75 0 01-1.5 0v-2.25A.75.75 0 0112 18zM7.772 17.303a.75.75 0 00-1.06 1.06l1.59 1.591a.75.75 0 001.061-1.06l-1.59-1.591zM6 12a.75.75 0 01-.75.75H3a.75.75 0 010-1.5h2.25A.75.75 0 016 12zM6.166 5.106a.75.75 0 011.06 1.06L5.636 7.756a.75.75 0 01-1.061-1.06l1.59-1.59z"/></svg>
        <svg id="clMoon" style="width:1.05rem;height:1.05rem;display:none" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M9.528 1.718a.75.75 0 01.162.819A8.97 8.97 0 009 6a9 9 0 009 9 8.97 8.97 0 003.463-.69.75.75 0 01.981.98 10.503 10.503 0 01-9.694 6.46c-5.799 0-10.5-4.701-10.5-10.5 0-4.368 2.667-8.112 6.46-9.694a.75.75 0 01.818.162z" clip-rule="evenodd"/></svg>
    </button>

    <div class="cl-stage">
        <div class="cl-shell">

            {{-- Visual Hero Panel (Existing Aircraft Cabin Photo) --}}
            <div class="cl-visual" style="background-image: url('{{ asset('images/cabin-bg.jpg') }}');">
                <div class="cl-visual-top">
                    <div class="cl-brand">
                        <div class="cl-brand-logo">
                            <img src="{{ asset('images/lion-logo.png') }}" alt="Cluster Cabin Maintenance">
                        </div>
                        <div>
                            <div class="cl-brand-name">Cluster Cabin Maintenance</div>
                            <div class="cl-brand-sub">Batam Aero Technic</div>
                        </div>
                    </div>
                </div>

                <div class="cl-visual-body">
                    <div class="cl-pill">
                        <span class="cl-pill-dot"></span>
                        Batam Aero Technic &bull; Lion Air Group
                    </div>
                    <h1 class="cl-h1"><span>Cluster Cabin</span><br>Maintenance</h1>
                    <p class="cl-hero-p">Integrated system documentation, operational reporting, production control, and cabin maintenance monitoring across all stations.</p>
                    <div class="cl-stats">
                        <div>
                            <div class="cl-sn">24/7</div>
                            <div class="cl-sl">Monitoring</div>
                        </div>
                        <div class="cl-sd"></div>
                        <div>
                            <div class="cl-sn">24+</div>
                            <div class="cl-sl">Stations</div>
                        </div>
                        <div class="cl-sd"></div>
                        <div>
                            <div class="cl-sn">All AOC</div>
                            <div class="cl-sl">Lion Group</div>
                        </div>
                    </div>
                </div>

                <div class="cl-visual-foot">
                    &copy; {{ date('Y') }} Cluster Cabin Maintenance &mdash; Batam Aero Technic.
                </div>
            </div>

            {{-- Overlapping Frosted-Glass Login Sheet --}}
            <div class="cl-sheet">
                <div class="cl-sheet-rings" aria-hidden="true"></div>

                <div>
                    <div class="cl-handle" aria-hidden="true">
                        <span class="cl-handle-bar"></span>
                        <span class="cl-handle-dot"></span>
                        <span class="cl-handle-dot"></span>
                    </div>

                    <div class="cl-sheet-inner">
                        <div class="cl-card-box">
                            <div wire:loading wire:target="login" class="cl-card-progress" aria-hidden="true"></div>
                            <div class="cl-hdr">
                                <div class="cl-hdr-badge">
                                    <span class="cl-hdr-badge-dot"></span>
                                    Portal Akses Karyawan
                                </div>
                                <h2 class="cl-hdr-t">Selamat Datang</h2>
                                <p class="cl-hdr-s">Masuk ke akun karyawan Anda untuk melanjutkan.</p>
                            </div>

                            <form wire:submit="login" class="cl-form" novalidate>
                                {{-- ID Karyawan --}}
                                <div class="cl-fld">
                                    <div class="cl-lbl-row">
                                        <label for="nik" class="cl-lbl">ID Karyawan</label>
                                    </div>
                                    <div class="cl-iw @error('nik') is-error @enderror" id="clNik">
                                        <div class="cl-iw-ic">
                                            <svg style="width:1rem;height:1rem;display:block" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M7.5 6a4.5 4.5 0 119 0 4.5 4.5 0 01-9 0zM3.751 20.105a8.25 8.25 0 0116.498 0 .75.75 0 01-.437.695A18.683 18.683 0 0112 22.5c-2.786 0-5.433-.608-7.812-1.7a.75.75 0 01-.437-.695z" clip-rule="evenodd"/></svg>
                                        </div>
                                        <input wire:model="nik" wire:loading.attr="disabled" wire:target="login" type="text" id="nik" class="cl-inp"
                                            placeholder="Masukkan ID karyawan Anda" autocomplete="username" @error('nik') aria-invalid="true" @enderror
                                            onfocus="this.closest('.cl-iw').classList.add('f')"
                                            onblur="this.closest('.cl-iw').classList.remove('f')">
                                    </div>
                                    @error('nik')
                                    <div class="cl-err">
                                        <svg style="width:.875rem;height:.875rem;flex-shrink:0;display:block" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 5zm0 10a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/></svg>
                                        <span>{{ $message }}</span>
                                    </div>
                                    @enderror
                                </div>

                                {{-- Password --}}
                                <div class="cl-fld">
                                    <div class="cl-lbl-row">
                                        <label for="password" class="cl-lbl">Password</label>
                                        <span class="cl-forgot" title="Hubungi administrator untuk reset password">Lupa? Hubungi admin</span>
                                    </div>
                                    <div class="cl-iw @error('password') is-error @enderror" id="clPw">
                                        <div class="cl-iw-ic">
                                            <svg style="width:1rem;height:1rem;display:block" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M12 1.5a5.25 5.25 0 00-5.25 5.25v3a3 3 0 00-3 3v6.75a3 3 0 003 3h10.5a3 3 0 003-3v-6.75a3 3 0 00-3-3v-3c0-2.9-2.35-5.25-5.25-5.25zm3.75 8.25v-3a3.75 3.75 0 10-7.5 0v3h7.5z" clip-rule="evenodd"/></svg>
                                        </div>
                                        <input wire:model="password" wire:loading.attr="disabled" wire:target="login" type="password" id="password" class="cl-inp"
                                            placeholder="Masukkan password Anda" autocomplete="current-password" @error('password') aria-invalid="true" @enderror
                                            onfocus="this.closest('.cl-iw').classList.add('f')"
                                            onblur="this.closest('.cl-iw').classList.remove('f')">
                                        <button type="button" class="cl-eye" wire:ignore aria-label="Toggle password"
                                            onclick="var i=document.getElementById('password'),a=document.getElementById('clEyeS'),b=document.getElementById('clEyeH');if(i.type==='password'){i.type='text';a.style.display='none';b.style.display='block'}else{i.type='password';a.style.display='block';b.style.display='none'}">
                                            <svg id="clEyeS" style="width:1rem;height:1rem;display:block" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 15a3 3 0 100-6 3 3 0 000 6z"/><path fill-rule="evenodd" d="M1.323 11.447C2.811 6.976 7.028 3.75 12.001 3.75c4.97 0 9.185 3.223 10.675 7.69.12.362.12.752 0 1.113-1.487 4.471-5.705 7.697-10.677 7.697-4.97 0-9.186-3.223-10.675-7.69a1.762 1.762 0 010-1.113zM17.25 12a5.25 5.25 0 11-10.5 0 5.25 5.25 0 0110.5 0z" clip-rule="evenodd"/></svg>
                                            <svg id="clEyeH" style="width:1rem;height:1rem;display:none" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M3.53 2.47a.75.75 0 00-1.06 1.06l18 18a.75.75 0 101.06-1.06l-18-18zM22.676 12.553a11.249 11.249 0 01-2.631 4.31l-3.099-3.099a5.25 5.25 0 00-6.71-6.71L7.759 4.577a11.217 11.217 0 014.242-.827c4.97 0 9.185 3.223 10.675 7.69.12.362.12.752 0 1.113z"/><path d="M15.75 12c0 .18-.013.357-.037.53l-4.244-4.243A3.75 3.75 0 0115.75 12zM12.22 15.713l-4.243-4.244a3.75 3.75 0 004.243 4.243z"/></svg>
                                        </button>
                                    </div>
                                    @error('password')
                                    <div class="cl-err">
                                        <svg style="width:.875rem;height:.875rem;flex-shrink:0;display:block" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 5zm0 10a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/></svg>
                                        <span>{{ $message }}</span>
                                    </div>
                                    @enderror
                                </div>

                                {{-- Pill Submit Button with FocusFlow Soft Lime Circular Arrow --}}
                                <button type="submit" class="cl-btn" id="clSubmit" wire:loading.attr="disabled" wire:target="login">
                                    <span wire:loading.remove wire:target="login">Masuk</span>
                                    <span wire:loading.inline-flex wire:target="login" class="cl-btn-loading">
                                        <svg class="cl-spinner" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                            <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity="0.25"></circle>
                                            <path fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" opacity="0.9"></path>
                                        </svg>
                                        <span>Memverifikasi...</span>
                                    </span>
                                    <span class="cl-btn-arrow" aria-hidden="true">
                                        <svg style="width:1rem;height:1rem;display:block" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd"/></svg>
                                    </span>
                                </button>
                            </form>

                            <div class="cl-note">
                                <svg style="width:.9rem;height:.9rem;flex-shrink:0;display:block;color:var(--blue);margin-top:.1rem" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a.75.75 0 000 1.5h.253a.25.25 0 01.244.304l-.459 2.066A1.75 1.75 0 0010.747 15H11a.75.75 0 000-1.5h-.253a.25.25 0 01-.244-.304l.459-2.066A1.75 1.75 0 009.253 9H9z" clip-rule="evenodd"/></svg>
                                <p>Login pertama kali akan diarahkan untuk mengganti password default sebelum mengakses sistem.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <p class="cl-pw">&copy; {{ date('Y') }} <strong>Batam Aero Technic</strong> &middot; Lion Air Group</p>
            </div>

        </div>
    </div>

    {{-- Smooth Login -> Dashboard Transition Overlay --}}
    <div id="clLaunch" class="cl-launch" wire:ignore aria-hidden="true">
        <div class="cl-launch-card">
            <div class="cl-launch-brand">
                <img src="{{ asset('images/lion-logo.png') }}" alt="Cluster Cabin Maintenance">
            </div>
            <svg class="cl-launch-check" viewBox="0 0 52 52" aria-hidden="true">
                <circle class="cl-launch-ring" cx="26" cy="26" r="23"></circle>
                <path class="cl-launch-tick" d="M16 26.8l6.8 6.8 13.6-14.4"></path>
            </svg>
            <h2 class="cl-launch-title">Login Berhasil</h2>
            <p class="cl-launch-sub">Menyiapkan Dashboard...</p>
            <div class="cl-launch-track">
                <div class="cl-launch-progress"></div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function(){
    var html=document.documentElement,r=document.getElementById('clRoot'),s=document.getElementById('clSun'),m=document.getElementById('clMoon'),raf=null;
    function pop(el){
        if(!el)return;
        el.classList.remove('cl-icon-pop');
        void el.offsetWidth;
        el.classList.add('cl-icon-pop');
    }
    function set(t,animateIcon){
        if(raf){cancelAnimationFrame(raf);raf=null;}
        if(r)r.classList.add('cl-no-trans');
        if(t==='light'){html.classList.add('cl-light');}
        else{html.classList.remove('cl-light');}
        if(r)void r.offsetHeight;
        raf=requestAnimationFrame(function(){
            if(r)r.classList.remove('cl-no-trans');
            raf=null;
            if(animateIcon){pop(t==='light'?m:s);}
        });
    }
    var sv=null;
    try{sv=localStorage.getItem('cbm-theme');}catch(e){}
    if(sv){set(sv,false);}else if(window.matchMedia&&window.matchMedia('(prefers-color-scheme:light)').matches){set('light',false);}else{set('dark',false);}
    window.clToggle=function(){var n=html.classList.contains('cl-light')?'dark':'light';try{localStorage.setItem('cbm-theme',n);}catch(e){}set(n,true);};

    function bindLaunchRedirect(){
        if(window.__clRedirectBound||!window.Livewire||typeof window.Livewire.interceptRequest!=='function')return;
        window.__clRedirectBound=true;
        window.Livewire.interceptRequest(function(ctx){
            if(!ctx||typeof ctx.onRedirect!=='function')return;
            ctx.onRedirect(function(payload){
                if(!payload||!payload.url)return;
                payload.preventDefault();
                try{sessionStorage.setItem('cbm-login-launch','1');}catch(e){}
                var stage=document.querySelector('.cl-stage');
                var launch=document.getElementById('clLaunch');
                if(stage)stage.classList.add('cl-leaving');
                if(launch){
                    launch.setAttribute('aria-hidden','false');
                    launch.classList.add('is-active');
                }
                var reduced=window.matchMedia&&window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                setTimeout(function(){
                    window.location.assign(payload.url);
                },reduced?60:140);
            });
            if(typeof ctx.onFinish==='function'){
                ctx.onFinish(function(){
                    setTimeout(function(){
                        var errInp=document.querySelector('.cl-iw.is-error .cl-inp');
                        if(errInp){try{errInp.focus();}catch(e){}}
                    },40);
                });
            }
        });
    }
    document.addEventListener('livewire:init',bindLaunchRedirect);
    bindLaunchRedirect();

    if(r){
        r.addEventListener('focusin',function(ev){
            if(window.innerWidth>=860)return;
            var t=ev.target;
            if(!t||!t.classList||!t.classList.contains('cl-inp'))return;
            var fld=t.closest('.cl-fld')||t;
            setTimeout(function(){
                try{fld.scrollIntoView({behavior:'smooth',block:'center',inline:'nearest'});}catch(e){}
            },260);
        });
    }
})();
</script>
@endpush
