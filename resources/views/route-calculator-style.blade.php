{{-- Its own styles, so that the form does not depend on the CSS build of the application. --}}
<style>
    .taxi-calculator {
        --taxi-accent: #111827;
        --taxi-border: #d1d5db;

        & *, & *::before { box-sizing: border-box; }
        & [hidden] { display: none !important; }
        & :is(p, h2, ul) { margin: 0; padding: 0; }
        & ul { list-style: none; }

        &.taxi-stack, & .taxi-stack { display: grid; grid-template-columns: minmax(0, 1fr); gap: 16px; }
        & .taxi-field { position: relative; }
        & .taxi-columns { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        & .taxi-label { display: block; margin-bottom: 4px; font-size: 14px; font-weight: 500; }
        & .taxi-input {
            display: block; width: 100%; min-width: 0; margin: 0; padding: 8px 12px; border: 1px solid var(--taxi-border); border-radius: 8px;
            background: transparent; color: inherit; font: inherit; font-size: 16px;
        }
        & .taxi-input[aria-invalid=true] { border-color: #dc2626; }
        & :is(.taxi-input, .taxi-button):focus-visible { outline: 2px solid #2563eb; outline-offset: 1px; }

        & .taxi-list {
            position: absolute; inset-inline: 0; z-index: 20; max-height: 320px; margin-top: 4px; padding: 4px 0; overflow-y: auto;
            border: 1px solid var(--taxi-border); border-radius: 8px; background: #fff; color: #111827; box-shadow: 0 10px 20px #0002;
        }
        & .taxi-option { padding: 8px 12px; cursor: pointer; }
        & .taxi-option:is(:hover, [aria-selected=true]) { background: #f3f4f6; }
        & .taxi-option span { display: block; }
        & .taxi-option-main { font-weight: 500; }

        & .taxi-card { padding: 16px; border: 1px solid var(--taxi-border); border-radius: 8px; }
        & .taxi-title { font-size: 18px; font-weight: 600; }
        & .taxi-summary { font-weight: 500; }
        & .taxi-lines { margin: 8px 0; font-size: 14px; }
        & .taxi-line { display: flex; align-items: baseline; justify-content: space-between; gap: 16px; padding: 4px 0; }
        & .taxi-line span:last-child { white-space: nowrap; }
        & .taxi-help { font-size: 14px; opacity: .7; }
        & .taxi-error { font-size: 14px; color: #dc2626; }
        & .taxi-field ~ .taxi-error, & .taxi-input + .taxi-error { margin-top: 4px; }

        & .taxi-button {
            justify-self: start; padding: 12px 20px; border: 0; border-radius: 8px; background: var(--taxi-accent); color: #fff;
            font: inherit; font-weight: 500; cursor: pointer;
        }
        & .taxi-button:disabled { opacity: .6; cursor: default; }
        & .taxi-map { height: 384px; border-radius: 8px; isolation: isolate; }
    }

    @media (prefers-color-scheme: dark) {
        .taxi-calculator { --taxi-border: #6b7280; }
    }

    @media (max-width: 480px) {
        .taxi-calculator form .taxi-columns { grid-template-columns: minmax(0, 1fr); }
        .taxi-calculator .taxi-button { width: 100%; }
        .taxi-calculator .taxi-columns { gap: 12px; }
        .taxi-calculator .taxi-input:is([type=date], [type=time]) { padding-inline: 8px 4px; letter-spacing: -.02em; }
    }
</style>
