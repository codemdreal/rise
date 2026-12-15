<?php

namespace App\Controllers;

class Pwa extends App_Controller {
  function __construct() {
    parent::__construct();
    helper(array('general'));
  }

  public function manifest() {
    $base_url = base_url();

    $pwa_theme_color = get_setting("pwa_theme_color");
    if (!$pwa_theme_color) {
      $pwa_theme_color = "#1c2026";
    }


    // Detect if the device is mobile
    $isMobile = preg_match('/(android|iphone|ipad|windows phone)/i', get_array_value($_SERVER, 'HTTP_USER_AGENT'));

    $display_mode = "standalone";
    if (!$isMobile) {
      $display_mode = "minimal-ui";
    }

    $manifest = [
      "name" => get_setting("app_title"),
      "short_name" => get_pwa_short_name(),
      "id" => "{$base_url}index.php",
      "start_url" => "{$base_url}index.php",
      "scope" => $base_url,
      "display" => $display_mode,
      "background_color" => $pwa_theme_color,
      "theme_color" => $pwa_theme_color,
      "icons" => [
        [
          "src" => get_pwa_icon_url(),
          "sizes" => "192x192",
          "type" => "image/png",
          "purpose" => "any"
        ]
      ]
    ];

    // Set the content type to application/json
    return $this->response->setContentType('application/json')
      ->setBody(json_encode($manifest));
  }

  private function _urls_to_cache() {
    $base_url = base_url();

    $urls = array(
      "assets/js/app.all.js",
      "assets/bootstrap/css/bootstrap.min.css",
      "assets/js/select2/select2.css",
      "assets/js/select2/select2-bootstrap.min.css",
      "assets/css/app.all.css",
      "assets/js/push_notification/pusher/pusher.min.js",
      "assets/js/push_notification/pusher/pusher.beams.min.js",
      "assets/js/summernote/summernote.css",
      "assets/js/summernote/summernote.min.js",
      "assets/js/summernote/lang/summernote-en-US.js",
      "assets/js/fullcalendar/fullcalendar.min.css",
      "assets/js/fullcalendar/locales-all.min.js",
      "assets/js/fullcalendar/fullcalendar.min.js"
    );

    foreach ($urls as $key => $url) {
      $urls[$key] = "{$base_url}{$url}?v=" . get_asset_version($url); //same url as load_css/load_js
    }

    $urls[] = "{$base_url}assets/images/avatar.jpg";

    return $urls;
  }

  //standalone service worker for browser
  public function service_worker() {
    header("Content-Type: application/javascript");
    header("Service-Worker-Allowed: /");

    $app_version = get_setting("app_version");
    $base_url = base_url();
    $urlsToCache = $this->_urls_to_cache();

    // Convert PHP array to JS array string
    $jsUrlsArray = json_encode($urlsToCache, JSON_UNESCAPED_SLASHES);


    //pusher beams sdk only when pusher is the push service; web push is handled below
    $import_beams_sdk = \App\Libraries\Live_events::is_pusher_active() && get_setting("pusher_beams_instance_id");
    $beams_import = $import_beams_sdk ? "importScripts('{$base_url}assets/js/service-worker.js?v={$app_version}');" : "";

    $plugin_imports = $this->_plugin_import_scripts($base_url);

    $serviceWorkerScript = "
      const CACHE_NAME = 'pwa-cache-{$app_version}';
      const urlsToCache = {$jsUrlsArray};

      self.addEventListener('install', event => {
        event.waitUntil(
          caches.open(CACHE_NAME)
            .then(cache => {
              return cache.addAll(urlsToCache);
            })
        );
      });
      
      /*
      self.addEventListener('fetch', event => {
        const url = new URL(event.request.url);
        
        // Skip cross-origin requests
        if (url.origin !== self.location.origin) return;
        
        // Only handle requests that are in urlsToCache
        const shouldCache = urlsToCache.some(cacheUrl => {
          return url.href === new URL(cacheUrl, self.location.origin).href;
        });
        
        if (!shouldCache) return;
        
        event.respondWith(
          caches.match(event.request).then(response => {
            return response || fetch(event.request);
          })
        );
        
      });
      */

      self.addEventListener('activate', event => {
        const cacheWhitelist = [CACHE_NAME];
        event.waitUntil(
          caches.keys().then(cacheNames => {
            return Promise.all(
              cacheNames.map(cacheName => {
                if (cacheWhitelist.indexOf(cacheName) === -1) {
                  return caches.delete(cacheName);
                }
              })
            );
          })
        );
      });

      //built-in web push: payload {rise: {title, message, icon, notification_id, url_attributes, url}}
      self.addEventListener('push', event => {
        let payload = null;
        try {
          payload = event.data ? event.data.json() : null;
        } catch (e) {
          payload = null;
        }

        if (!payload || !payload.rise) {
          return; //not ours (pusher beams handles its own)
        }

        const data = payload.rise;

        //app icon badge (installed app): the recipient's unread count. a plugin can take it over with self.riseAppBadge = false
        if (typeof data.badge === 'number' && self.riseAppBadge !== false && self.navigator && self.navigator.setAppBadge) {
          (data.badge > 0 ? self.navigator.setAppBadge(data.badge) : self.navigator.clearAppBadge()).catch(() => {});
        }

        event.waitUntil(
          clients.matchAll({ type: 'window', includeUncontrolled: true }).then(clientsArr => {
            const hasFocus = clientsArr.some(client => client.focused);
            const ua = (self.navigator && self.navigator.userAgent) || '';
            const isSafari = /Safari/.test(ua) && !/Chrome|Chromium|CriOS|Edg|OPR|Android/.test(ua); //safari needs a visible notification for every push

            const show = !hasFocus || isSafari || data.test_event;
            clientsArr.forEach(client => client.postMessage({ type: 'RISE_PUSH', data: data, shown: show }));

            if (!show) {
              return; //the focused page shows it in the app
            }

            return self.registration.showNotification(data.title || '', {
              body: data.message || '',
              icon: data.icon,
              tag: 'rise-notification-' + (data.notification_id || Date.now()),
              data: { rise: data }
            });
          })
        );
      });

      self.addEventListener('notificationclick', event => {
        const data = event.notification.data || {};
        event.notification.close();

        event.waitUntil(
          clients.matchAll({ type: 'window', includeUncontrolled: true }).then(clientsArr => {
            const client = clientsArr.find(c => c.focused) || clientsArr[0];
            if (client) {
              client.postMessage({ type: 'NOTIFICATION_CLICKED', data: data });
              return client.focus();
            }

            if (data.rise && data.rise.url) {
              return clients.openWindow(data.rise.url);
            }
          })
        );
      });

      {$beams_import}

      {$plugin_imports}
      
      ";

    // Set the content type to application/javascript and return the script
    return $this->response->setContentType('application/javascript')->setBody($serviceWorkerScript);
  }

  /*
   * Scripts of plugins for the service worker (push, notificationclick, app badge...):
   * app_hooks()->add_filter('app_filter_service_worker_import_scripts', function ($scripts) { $scripts[] = get_file_uri("plugins/X/assets/js/sw.js"); return $scripts; });
   * Only same origin urls under the app. Each one is imported in a try/catch, so a broken script can't stop the core worker.
   */
  private function _plugin_import_scripts($base_url) {
    try {
      $scripts = app_hooks()->apply_filters('app_filter_service_worker_import_scripts', array());
    } catch (\Throwable $ex) {
      log_message('error', '[Service worker] ' . $ex->getMessage());
      return "";
    }

    if (!is_array($scripts)) {
      return "";
    }

    $imports = array();
    foreach ($scripts as $url) {
      if (!is_string($url) || !$url || preg_match('/[\s\\\\]/', $url)) {
        continue;
      }

      if (!preg_match('/^[a-z][a-z0-9+.-]*:/i', $url) && strpos($url, "//") !== 0) {
        $url = $base_url . ltrim($url, "/"); //relative to the app
      }

      if (strpos($url, $base_url) !== 0 || strpos($url, "..") !== false) {
        log_message('error', '[Service worker] skipped script (not under the app url): ' . $url);
        continue; //same origin only
      }

      $imports[$url] = "try { importScripts(" . json_encode($url, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . "); } catch (e) { console.error('Service worker script failed: ' + " . json_encode($url, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . ", e); }";
    }

    return implode("\n      ", $imports);
  }
}
