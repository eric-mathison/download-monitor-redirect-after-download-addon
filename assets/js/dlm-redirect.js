;(function ($) {
  "use strict"

  // Helper to extract download ID from common Download Monitor link patterns
  function extractDownloadId(href, $el) {
    if (!href) {
      return null
    }

    // Common query string: ?download_id=123
    var m = href.match(/[\?&]download_id=(\d+)/)
    if (m) return parseInt(m[1], 10)

    // Look for /download/<id>/ or /download/<slug>/<id>/ etc.
    var m2 = href.match(/\/download\/(\d+)(?:\/|$)/)
    if (m2) return parseInt(m2[1], 10)

    // Data attributes set by Download Monitor (best-effort)
    if ($el && $el.data && $el.data("dlm-id")) {
      return parseInt($el.data("dlm-id"), 10)
    }
    if ($el && $el.data && $el.data("download-id")) {
      return parseInt($el.data("download-id"), 10)
    }

    return null
  }

  function fetchRedirectForIds(ids) {
    var promises = {}
    ids.forEach(function (id) {
      var url = DLM_Redirect_Settings.rest_base + id
      promises[id] = $.ajax({
        url: url,
        method: "GET",
        beforeSend: function (xhr) {
          xhr.setRequestHeader("X-WP-Nonce", DLM_Redirect_Settings.nonce)
        },
      })
    })
    return promises
  }

  $(function () {
    if (!DLM_Redirect_Settings || !DLM_Redirect_Settings.enable_redirects) {
      return
    }

    var selector =
      'a.dlm-download-link, a.dlm-download, a.dlm-download-button, a[href*="?download_id="], a[href*="/download/"]'
    var $links = $(selector)

    if (!$links.length) {
      return
    }

    var idSet = {}
    var idMap = {} // id -> {redirect_url, delay}

    $links.each(function () {
      var $el = $(this)
      var href = $el.attr("href")
      var id = extractDownloadId(href, $el)
      if (id) {
        idSet[id] = true
      }
    })

    var ids = Object.keys(idSet)
    if (ids.length === 0) {
      return
    }

    var promises = fetchRedirectForIds(ids)

    $.each(promises, function (id, jqxhr) {
      jqxhr.done(function (data) {
        if (data && data.redirect_url) {
          idMap[id] = {
            redirect_url: data.redirect_url,
            delay: parseInt(data.delay, 10) || 0,
          }
        }
      })
    })

    $(selector).on("click", function (e) {
      var $el = $(this)
      var href = $el.attr("href")
      var id = extractDownloadId(href, $el)

      var info = id && idMap[id] ? idMap[id] : null

      // If no per-download info, use global defaults if they make sense
      if (
        !info &&
        DLM_Redirect_Settings &&
        DLM_Redirect_Settings.open_in_new_tab &&
        DLM_Redirect_Settings.global_delay >= 0
      ) {
        info = {
          redirect_url: "",
          delay: parseInt(DLM_Redirect_Settings.global_delay, 10),
        }
      }

      // If no redirect URL at all, do default behavior
      if (!info || !info.redirect_url) {
        return
      }

      // Only process if redirects are enabled globally
      if (!DLM_Redirect_Settings.enable_redirects) {
        return
      }

      e.preventDefault()
      e.stopPropagation()

      var redirectUrl = info.redirect_url
      var delay = parseInt(info.delay, 10) || 0

      // If settings indicate open_in_new_tab, try to open new tab
      if (DLM_Redirect_Settings.open_in_new_tab) {
        var newWin = window.open(href, "_blank")
        if (newWin) {
          try {
            newWin.focus()
          } catch (err) {
            /* ignore */
          }
          if (delay <= 0) {
            window.location.href = redirectUrl
          } else {
            setTimeout(function () {
              window.location.href = redirectUrl
            }, delay * 1000)
          }
        } else {
          // Popup blocked - fallback to same-tab nav
          window.location.href = href
          if (delay > 0) {
            setTimeout(function () {
              window.location.href = redirectUrl
            }, delay * 1000)
          }
        }
      } else {
        // Same-tab navigation: navigate to the download link then schedule redirect
        window.location.href = href
        if (delay > 0) {
          setTimeout(function () {
            window.location.href = redirectUrl
          }, delay * 1000)
        } else {
          setTimeout(function () {
            window.location.href = redirectUrl
          }, 1000)
        }
      }
    })
  })
})(jQuery)
