import React from 'react';

export default function AkumulasiLogoSvg({ className = 'w-5 h-5' }) {
    return (
        <svg
            viewBox="0 0 36 36"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            className={className}
            aria-hidden="true"
        >
            <defs>
                <linearGradient id="akumulasiGradBg" x1="2" y1="4" x2="34" y2="32" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stopColor="#0d9488" />
                    <stop offset="100%" stopColor="#10b981" />
                </linearGradient>
                <linearGradient id="akumulasiCoin" x1="18" y1="13" x2="31" y2="29" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stopColor="#fcd34d" />
                    <stop offset="100%" stopColor="#f59e0b" />
                </linearGradient>
            </defs>
            {/* Wallet / Ledger Base */}
            <rect x="3" y="7" width="24" height="20" rx="5" fill="url(#akumulasiGradBg)" />
            <path
                d="M7 7.5C7 5.567 8.567 4 10.5 4H22.5C24.433 4 26 5.567 26 7.5V9H7V7.5Z"
                fill="#14b8a6"
                fillOpacity="0.45"
            />
            <rect x="6.5" y="11" width="11" height="2.4" rx="1.2" fill="#ffffff" fillOpacity="0.85" />
            <rect x="6.5" y="15.5" width="7.5" height="2.4" rx="1.2" fill="#ffffff" fillOpacity="0.55" />
            {/* Coin Badge with Plus */}
            <circle cx="25.5" cy="22.5" r="8.5" fill="url(#akumulasiCoin)" stroke="#ffffff" strokeWidth="2" />
            <path
                d="M25.5 18.8V26.2M21.8 22.5H29.2"
                stroke="#ffffff"
                strokeWidth="2.2"
                strokeLinecap="round"
            />
        </svg>
    );
}
