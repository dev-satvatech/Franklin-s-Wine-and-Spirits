/* Franklin's Wine and Spirits: loaded in <head> on every page, before the first paint.
   Marks that JavaScript is running, so the CSS can hide no-JavaScript fallbacks (rules start with .js). */
document.documentElement.classList.add('js');
