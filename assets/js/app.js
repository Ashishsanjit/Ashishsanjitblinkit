"use strict";

window.BlinkitApp = Object.freeze({
    baseUrl: document.querySelector('link[rel="stylesheet"]')?.getAttribute("href")?.replace(/\/assets\/css\/style\.css$/, "") || ""
});
