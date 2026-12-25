// The page every reel shares. Load first, inside <body>, before engine.js.
document.write(`<div id="stage"><section id="sv"><svg id="film" viewBox="0 0 1080 1920"><defs>
<filter id="boil" filterUnits="userSpaceOnUse" x="-20" y="-20" width="1120" height="1960" color-interpolation-filters="sRGB"><feTurbulence id="bt" type="fractalNoise" baseFrequency=".014" numOctaves="2" seed="1" result="n"/><feDisplacementMap in="SourceGraphic" in2="n" scale="10" xChannelSelector="R" yChannelSelector="G"/></filter>
<clipPath id="eye"><ellipse cx="0" cy="0" rx="32" ry="34"/></clipPath>
<radialGradient id="glw"><stop offset="0" stop-color="#FFE9B0" stop-opacity=".75"/><stop offset="1" stop-color="#FFE9B0" stop-opacity="0"/></radialGradient>
<radialGradient id="gred"><stop offset=".35" stop-color="#C4122E" stop-opacity="0"/><stop offset="1" stop-color="#7A0A22" stop-opacity=".85"/></radialGradient></defs><g id="ink" filter="url(#boil)"></g></svg>
<div id="paper"></div><div id="vig2"></div><div id="world"></div><div id="rw"></div></section><div id="flash"></div><div id="grain"></div></div>`);
