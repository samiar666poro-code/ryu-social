
'use strict';

self.addEventListener('install', function (event) {
  event.waitUntil(self.skipWaiting());
});
self.addEventListener('activate', function (event) {
  event.waitUntil(self.clients.claim());
});
function safeText(value, fallback, maxLength) {
  if (typeof value !== 'string') return fallback;
  var text = value.replace(/[\u0000-\u001f\u007f]/g, ' ').trim();
  return text ? text.slice(0, maxLength) : fallback;
}
function safeAppUrl(value) {
  var base = new URL(self.registration.scope);
  var candidate;
  try { candidate = new URL(typeof value === 'string' ? value : './', base); }
  catch (error) { return base.href; }
  if (candidate.origin !== base.origin || !candidate.pathname.startsWith(base.pathname)) return base.href;
  return candidate.href;
}
function activeClientHasContext(clients, data, targetUrl) {
  var section = safeText(data.section, 'notifications', 32);
  var contextId = String(Number(data.contextId || 0) || '');
  var target = new URL(targetUrl);
  for (var i = 0; i < clients.length; i++) {
    var client = clients[i];
    if (!client || !client.url || client.visibilityState !== 'visible' || client.focused === false) continue;
    var current;
    try { current = new URL(client.url); } catch (error) { continue; }
    if (current.origin !== target.origin || !current.pathname.startsWith(new URL(self.registration.scope).pathname)) continue;
    var page = current.searchParams.get('page') || 'home';
    if (section === 'messages' && page === 'messages') return true;
    if (section === 'post' && (page === 'home' || (page === 'post' && contextId && current.searchParams.get('id') === contextId))) return true;
    if (section === 'home' && (page === 'home' || page === '')) return true;
    if (section === 'requests' && page === 'requests') return true;
    if (section === 'notifications' && page === 'notifications') return true;
  }
  return false;
}
self.addEventListener('push', function (event) {
  var data = {};
  try { data = event.data ? event.data.json() : {}; }
  catch (error) { data = { body: event.data ? event.data.text() : '' }; }
  if (!data || typeof data !== 'object') data = {};
  var title = safeText(data.title, 'Ryu', 80);
  var body = safeText(data.body, 'یک اعلان تازه در Ryu داری.', 180);
  var tag = safeText(data.tag, 'ryu-notification', 100);
  var icon = safeAppUrl(data.icon || 'ryu-notification.png');
  var badge = safeAppUrl(data.badge || 'ryu-badge.png');
  var url = safeAppUrl(data.url || './');
  event.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (windows) {
    if (activeClientHasContext(windows, data, url)) {
      windows.forEach(function (client) {
        if (client && client.visibilityState === 'visible' && client.focused !== false && 'postMessage' in client) {
          client.postMessage({ type: 'RYU_PUSH_SUPPRESSED', section: data.section || '', contextId: Number(data.contextId || 0) });
        }
      });
      return Promise.resolve();
    }
    return self.registration.showNotification(title, {
      body: body,
      icon: icon,
      badge: badge,
      tag: tag,
      renotify: false,
      silent: false,
      vibrate: [140, 70, 140],
      requireInteraction: false,
      dir: 'auto',
      lang: 'fa',
      data: { url: url },
      timestamp: Date.now()
    });
  }));
});
self.addEventListener('notificationclick', function (event) {
  event.notification.close();
  var targetUrl = safeAppUrl(event.notification && event.notification.data ? event.notification.data.url : './');
  event.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (windows) {
    for (var i = 0; i < windows.length; i++) {
      var client = windows[i];
      if (client.url && client.url.indexOf(new URL(self.registration.scope).origin) === 0 && 'focus' in client) {
        return client.navigate ? client.navigate(targetUrl).then(function (navigated) {
          return (navigated || client).focus();
        }).catch(function () { return client.focus(); }) : client.focus();
      }
    }
    return self.clients.openWindow(targetUrl);
  }));
});
