/**
 * TechPinik Meta Pixel + Conversions API bridge
 * - Standard events with eventID for Pixel↔CAPI dedup
 * - fbclid → _fbc persistence
 * - Auto AddToCart / AddToWishlist via localStorage hooks
 * - Auto InitiateCheckout on checkout pages
 */
(function (window, document) {
  'use strict';

  if (window.TechPinikMeta && window.TechPinikMeta.__ready) return;

  var CFG = window.TECHPINIK_META || {};
  var CURRENCY = CFG.currency || 'BDT';
  var CAPI_URL = CFG.capiUrl || '/api/meta-capi-event.php';
  var COOKIE_DAYS = 90;

  function uuid() {
    if (window.crypto && crypto.randomUUID) return crypto.randomUUID();
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
      var r = (Math.random() * 16) | 0;
      var v = c === 'x' ? r : (r & 0x3) | 0x8;
      return v.toString(16);
    });
  }

  function setCookie(name, value, days) {
    var maxAge = (days || COOKIE_DAYS) * 86400;
    document.cookie = name + '=' + encodeURIComponent(value) +
      '; path=/; max-age=' + maxAge + '; SameSite=Lax';
  }

  function getCookie(name) {
    var m = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/([.$?*|{}()[\]\\/+^])/g, '\\$1') + '=([^;]*)'));
    return m ? decodeURIComponent(m[1]) : '';
  }

  function getParam(name) {
    try {
      return new URLSearchParams(window.location.search).get(name) || '';
    } catch (e) {
      return '';
    }
  }

  function persistFbclid() {
    var fbclid = getParam('fbclid') || '';
    if (fbclid) {
      try { sessionStorage.setItem('fbclid', fbclid); } catch (e) {}
      try { localStorage.setItem('fbclid', fbclid); } catch (e) {}
      var fbc = 'fb.1.' + Date.now() + '.' + fbclid;
      setCookie('_fbc', fbc, COOKIE_DAYS);
      return fbc;
    }
    if (!getCookie('_fbc')) {
      var stored = '';
      try { stored = sessionStorage.getItem('fbclid') || localStorage.getItem('fbclid') || ''; } catch (e) {}
      if (stored) {
        var rebuilt = 'fb.1.' + Date.now() + '.' + stored;
        setCookie('_fbc', rebuilt, COOKIE_DAYS);
        return rebuilt;
      }
    }
    return getCookie('_fbc') || '';
  }

  function cartValue(items) {
    return (items || []).reduce(function (s, i) {
      return s + (parseFloat(i.price) || 0) * (parseInt(i.quantity, 10) || 1);
    }, 0);
  }

  function contentPayload(items) {
    var content_ids = [];
    var contents = [];
    var num_items = 0;
    (items || []).forEach(function (i) {
      var id = String(i.id != null ? i.id : (i.product_id != null ? i.product_id : ''));
      var qty = parseInt(i.quantity, 10) || 1;
      var price = parseFloat(i.price) || 0;
      if (!id) return;
      content_ids.push(id);
      contents.push({ id: id, quantity: qty, item_price: price });
      num_items += qty;
    });
    return {
      content_ids: content_ids,
      contents: contents,
      num_items: num_items,
      content_type: 'product',
      currency: CURRENCY,
      value: Math.round(cartValue(items) * 100) / 100
    };
  }

  function sendCapi(eventName, params, eventId) {
    if (!CAPI_URL) return;
    var body = JSON.stringify({
      event_name: eventName,
      event_id: eventId,
      event_source_url: window.location.href,
      custom_data: params || {},
      fbp: getCookie('_fbp') || '',
      fbc: getCookie('_fbc') || '',
      user_data: (function () {
        var ud = {};
        try {
          var saved = JSON.parse(localStorage.getItem('tp_customer') || '{}');
          if (saved.phone) ud.phone = saved.phone;
          if (saved.name) ud.name = saved.name;
        } catch (e) {}
        return ud;
      })()
    });
    try {
      if (navigator.sendBeacon) {
        navigator.sendBeacon(CAPI_URL, new Blob([body], { type: 'application/json' }));
      } else {
        fetch(CAPI_URL, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: body,
          keepalive: true,
          credentials: 'same-origin'
        }).catch(function () {});
      }
    } catch (e) {}
  }

  function track(eventName, params, eventId) {
    params = params || {};
    eventId = eventId || (eventName.toLowerCase() + '_' + uuid());
    if (typeof window.fbq === 'function') {
      try {
        window.fbq('track', eventName, params, { eventID: eventId });
      } catch (e) {
        try { window.fbq('track', eventName, params); } catch (e2) {}
      }
    }
    if (window.ttq && typeof window.ttq.track === 'function') {
      var tiktokEventName = eventName === 'Purchase' ? 'CompletePayment' : eventName;
      var tiktokParams = Object.assign({}, params);
     // Ensure content_id is populated for TikTok (required for Purchase/CompletePayment events).
     // TikTok rejects content_id that is empty or whitespace-only.
     var resolvedContentId = '';
     if (tiktokParams.content_id) {
       resolvedContentId = String(tiktokParams.content_id).trim();
     }
     if (!resolvedContentId && params.content_ids && params.content_ids.length) {
       resolvedContentId = String(params.content_ids[0]).trim();
     }
     if (resolvedContentId) {
       tiktokParams.content_id = resolvedContentId;
     } else {
       delete tiktokParams.content_id;
      }
      try {
        window.ttq.track(tiktokEventName, tiktokParams);
      } catch (e) {}
    }
    sendCapi(eventName, params, eventId);
    return eventId;
  }

  function trackAddToCart(item) {
    var payload = contentPayload([item]);
    payload.content_name = item.name || '';
    return track('AddToCart', payload);
  }

  function trackViewContent(product) {
    product = product || {};
    var id = String(product.id || '');
    var payload = {
      content_ids: id ? [id] : [],
      content_type: 'product',
      content_name: product.name || '',
      content_category: product.category || '',
      currency: CURRENCY,
      value: parseFloat(product.price) || 0,
      contents: id ? [{ id: id, quantity: 1, item_price: parseFloat(product.price) || 0 }] : []
    };
    return track('ViewContent', payload);
  }

  function trackSearch(query, resultIds) {
    var payload = {
      search_string: String(query || ''),
      content_ids: (resultIds || []).map(String),
      content_type: 'product',
      currency: CURRENCY
    };
    return track('Search', payload);
  }

  function trackInitiateCheckout(cart) {
    cart = cart || [];
    try { cart = cart.length ? cart : JSON.parse(localStorage.getItem('cart') || '[]'); } catch (e) { cart = []; }
    if (!cart.length) return null;
    var payload = contentPayload(cart);
    return track('InitiateCheckout', payload, 'ic_' + Date.now());
  }

  function trackAddToWishlist(item) {
    var payload = contentPayload([item]);
    payload.content_name = item.name || '';
    return track('AddToWishlist', payload);
  }

  function trackPurchase(order) {
    order = order || {};
    var items = order.items || [];
    var payload = contentPayload(items);
    payload.value = parseFloat(order.value != null ? order.value : payload.value) || 0;
    payload.order_id = order.order_id || '';
    var eid = order.event_id || ('purchase_' + (order.order_id || uuid()));
    return track('Purchase', payload, eid);
  }

  function rememberCustomer(data) {
    try {
      var cur = JSON.parse(localStorage.getItem('tp_customer') || '{}');
      if (data.phone) cur.phone = String(data.phone).trim();
      if (data.name) cur.name = String(data.name).trim();
      localStorage.setItem('tp_customer', JSON.stringify(cur));
    } catch (e) {}
  }

  function parseCart(raw) {
    try { return JSON.parse(raw || '[]') || []; } catch (e) { return []; }
  }

  function qtyMap(cart) {
    var m = {};
    (cart || []).forEach(function (i) {
      var key = String(i.key || i.id || '');
      m[key] = (m[key] || 0) + (parseInt(i.quantity, 10) || 0);
    });
    return m;
  }

  function hookStorage() {
    var original = Storage.prototype.setItem;
    Storage.prototype.setItem = function (key, value) {
      var beforeCart = key === 'cart' ? parseCart(this.getItem('cart')) : null;
      var beforeWish = key === 'wishlist' ? parseCart(this.getItem('wishlist')) : null;
      original.apply(this, arguments);

      if (key === 'cart') {
        var after = parseCart(value);
        var beforeMap = qtyMap(beforeCart);
        var afterMap = qtyMap(after);
        Object.keys(afterMap).forEach(function (k) {
          if ((afterMap[k] || 0) > (beforeMap[k] || 0)) {
            var item = after.find(function (i) { return String(i.key || i.id) === k; });
            if (item) {
              var delta = Object.assign({}, item, {
                quantity: (afterMap[k] || 0) - (beforeMap[k] || 0)
              });
              trackAddToCart(delta);
            }
          }
        });
      }

      if (key === 'wishlist') {
        var wAfter = parseCart(value);
        var wBeforeIds = (beforeWish || []).map(function (i) { return String(i.id); });
        wAfter.forEach(function (item) {
          if (wBeforeIds.indexOf(String(item.id)) === -1) {
            trackAddToWishlist(item);
          }
        });
      }
    };
  }

  function autoPageEvents() {
    // Mirror Pixel PageView to CAPI with same eventID (non-blocking beacon)
    if (CFG.pageViewEventId) {
      sendCapi('PageView', {}, CFG.pageViewEventId);
    }

    var path = (window.location.pathname || '').toLowerCase();

    if (path.indexOf('checkout') !== -1 && path.indexOf('order-confirmation') === -1) {
      setTimeout(function () { trackInitiateCheckout(); }, 400);
    }

    if (CFG.viewContent && CFG.viewContent.id) {
      setTimeout(function () { trackViewContent(CFG.viewContent); }, 200);
    }

    if (CFG.search && CFG.search.query) {
      setTimeout(function () {
        trackSearch(CFG.search.query, CFG.search.content_ids || []);
      }, 200);
    }
  }

  persistFbclid();
  hookStorage();

  var api = {
    __ready: true,
    track: track,
    trackAddToCart: trackAddToCart,
    trackViewContent: trackViewContent,
    trackSearch: trackSearch,
    trackInitiateCheckout: trackInitiateCheckout,
    trackAddToWishlist: trackAddToWishlist,
    trackPurchase: trackPurchase,
    rememberCustomer: rememberCustomer,
    persistFbclid: persistFbclid,
    contentPayload: contentPayload
  };

  window.TechPinikMeta = api;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', autoPageEvents);
  } else {
    autoPageEvents();
  }
})(window, document);
