/*
 * m4p_homeabout
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */
/**
 * Company section: the film loads 300 px before it scrolls into view (phones take the phone film when there
 * is one) and plays muted in a loop while at least 40% of it is visible; it stops off-screen, on a hidden tab, with the pause button and with
 * reduced motion (then the button starts it). Long text blocks fold under "Read more".
 */
(function () {
  'use strict';

  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function film(media) {
    var video = media.querySelector('video');
    var button = media.querySelector('[data-m4p-about-toggle]');
    if (!video || !button) { return; }
    if (!source()) {
      video.remove();
      button.remove();
      return;
    }
    var wanted = !reduce;
    var inView = false;

    function source() {
      var mobile = video.getAttribute('data-src-mobile');
      var phone = mobile && window.matchMedia(video.getAttribute('data-mobile-media')).matches;

      return phone ? mobile : video.getAttribute('data-src');
    }

    function load() {
      if (!video.src) { video.src = source(); }
    }

    function sync() {
      if (wanted && inView && !document.hidden) {
        load();
        var started = video.play();
        if (started && started.catch) { started.catch(function () { /* autoplay refused: the photo stays */ }); }
      } else {
        video.pause();
      }
      button.classList.toggle('is-on', wanted);
      button.setAttribute('aria-label', button.getAttribute(wanted ? 'data-label-pause' : 'data-label-play'));
    }

    video.addEventListener('playing', function () { media.classList.add('is-playing'); });
    new IntersectionObserver(function (entries) {
      if (entries[0].isIntersecting && wanted) { load(); }
    }, { rootMargin: '300px 0px' }).observe(media);
    new IntersectionObserver(function (entries) {
      inView = entries[0].intersectionRatio >= 0.4;
      sync();
    }, { threshold: [0, 0.4] }).observe(media);
    document.addEventListener('visibilitychange', sync);
    button.addEventListener('click', function () { wanted = !wanted; sync(); });
    sync();
  }

  function fold(box) {
    var body = box.querySelector('.m4p-about__body');
    var button = box.querySelector('.m4p-about__more');
    if (!body || !button) { return; }
    // Measured near the viewport, and again on load: the stylesheet with the folded height may arrive
    // after this script.
    var near = false;
    var done = false;
    function measure() {
      if (done || !near || getComputedStyle(body).maxHeight === 'none') { return; }
      done = true;
      if (body.scrollHeight <= body.clientHeight + 1) {
        box.classList.add('is-open', 'is-short');
        button.hidden = true;
      }
    }
    new IntersectionObserver(function (entries) { near = entries[0].isIntersecting; measure(); }, { rootMargin: '200px 0px' }).observe(box);
    window.addEventListener('load', measure);
    var still = window.matchMedia('(prefers-reduced-motion: reduce)');
    // max-height cannot transition to or from "none": the move runs between measured pixel heights and the
    // inline value is dropped at the end, so the folded height stays in the stylesheet.
    body.addEventListener('transitionend', function (event) {
      if (event.propertyName === 'max-height' && box.classList.contains('is-open')) { body.style.maxHeight = ''; }
    });
    button.addEventListener('click', function () {
      var from = body.getBoundingClientRect().height;
      var open = box.classList.toggle('is-open');
      button.setAttribute('aria-expanded', String(open));
      button.querySelector('span').textContent = button.getAttribute(open ? 'data-label-less' : 'data-label-more');
      if (still.matches) { return; }
      body.style.maxHeight = from + 'px';
      void body.offsetHeight;
      body.style.maxHeight = open ? body.scrollHeight + 'px' : '';
    });
  }

  function start() {
    Array.prototype.forEach.call(document.querySelectorAll('[data-m4p-about-media]'), film);
    Array.prototype.forEach.call(document.querySelectorAll('[data-m4p-about-fold]'), fold);
  }

  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
})();
