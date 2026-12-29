/* ============================================================================
 * Classic 2010-2011 Facebook Vanilla JS + AJAX Interactive Layer
 * Powers: Top Jewel Dropdowns, Account Menu, Mobile Left Drawer, Publisher Tabs,
 * Instant AJAX Likes & Comments, Live Search Autocomplete, Friends on Chat Filter,
 * Quick Event Planner, and Real-Time Docked Bottom-Right Chat!
 * ============================================================================ */

(function () {
    'use strict';

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    document.addEventListener('DOMContentLoaded', function () {
        // 1. Mobile Left Sidebar Drawer Toggle
        var drawerBtn = document.getElementById('fb-drawer-toggle');
        var leftDrawer = document.getElementById('fb-left-drawer');
        if (drawerBtn && leftDrawer) {
            drawerBtn.addEventListener('click', function () {
                leftDrawer.classList.toggle('is-open');
            });
        }

        // 2. Top Notification Jewels & Account Dropdown
        var jewelBtns = document.querySelectorAll('.fb-jewel-btn[data-jewel]');
        var accountToggle = document.getElementById('fb-account-toggle');
        var accountMenu = document.getElementById('fb-account-menu');

        function closeAllPopovers() {
            document.querySelectorAll('.fb-jewel-dropdown').forEach(function (d) { d.classList.remove('is-open'); });
            document.querySelectorAll('.fb-jewel-btn').forEach(function (b) { b.classList.remove('is-active'); });
            if (accountMenu) accountMenu.classList.remove('is-open');
        }

        jewelBtns.forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                var key = btn.getAttribute('data-jewel');
                var dd = document.getElementById('jewel-' + key);
                var wasOpen = dd && dd.classList.contains('is-open');
                closeAllPopovers();
                if (dd && !wasOpen) {
                    dd.classList.add('is-open');
                    btn.classList.add('is-active');
                    if (key === 'notifs') {
                        fetch('ajax.php?action=mark_notifs_read', {
                            method: 'POST',
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': csrfToken() }
                        }).then(function () {
                            var badge = document.getElementById('fb-notif-badge');
                            if (badge) badge.style.display = 'none';
                        }).catch(function () {});
                    }
                }
            });
        });

        if (accountToggle && accountMenu) {
            accountToggle.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                var open = accountMenu.classList.contains('is-open');
                closeAllPopovers();
                if (!open) accountMenu.classList.add('is-open');
            });
        }

        document.addEventListener('click', function (e) {
            if (!e.target.closest('.fb-jewel-wrap') && !e.target.closest('.fb-account-wrap')) {
                closeAllPopovers();
            }
            var suggest = document.getElementById('fb-search-suggest');
            if (suggest && !e.target.closest('.fb-search-form')) {
                suggest.classList.remove('is-open');
            }
        });

        // 3. Top Search Bar Live Autocomplete
        var searchInput = document.getElementById('fb-top-search');
        var searchSuggest = document.getElementById('fb-search-suggest');
        var searchTimer = null;
        if (searchInput && searchSuggest) {
            searchInput.addEventListener('input', function () {
                clearTimeout(searchTimer);
                var q = searchInput.value.trim();
                if (q.length < 1) {
                    searchSuggest.classList.remove('is-open');
                    return;
                }
                searchTimer = setTimeout(function () {
                    fetch('ajax.php?action=search_suggest&q=' + encodeURIComponent(q), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        if (!data.ok || !data.items || data.items.length === 0) {
                            searchSuggest.classList.remove('is-open');
                            return;
                        }
                        var html = '';
                        data.items.forEach(function (it) {
                            html += '<a href="' + it.url + '" class="fb-jewel-item" style="text-decoration:none; color:#333;">'
                                  + '<img src="' + it.avatar + '" alt="" style="width:32px; height:32px; object-fit:cover;">'
                                  + '<div><div style="color:#3B5998; font-weight:bold;">' + it.title + '</div>'
                                  + '<div class="fb-muted" style="font-size:10px;">' + it.subtitle + '</div></div></a>';
                        });
                        html += '<div class="fb-jewel-ftr"><a href="search.php?q=' + encodeURIComponent(q) + '">See more results for "' + q.replace(/[<>&"]/g, '') + '"</a></div>';
                        searchSuggest.innerHTML = html;
                        searchSuggest.classList.add('is-open');
                    }).catch(function () {});
                }, 180);
            });
        }

        // 4. Multi-Mode Publisher ("Share: Status | Photo | Link | Video")
        var publisher = document.getElementById('fb-publisher');
        var composerText = document.getElementById('fb-composer-text');
        var postTypeInput = document.getElementById('fb-post-type');
        if (publisher && composerText) {
            composerText.addEventListener('focus', function () {
                publisher.classList.add('is-expanded');
            });

            document.querySelectorAll('.fb-share-tab').forEach(function (tab) {
                tab.addEventListener('click', function () {
                    var type = tab.getAttribute('data-type') || 'status';
                    publisher.classList.add('is-expanded');
                    if (postTypeInput) postTypeInput.value = type;

                    document.querySelectorAll('.fb-share-tab').forEach(function (t) { t.classList.remove('is-active'); });
                    tab.classList.add('is-active');

                    ['photo', 'link', 'video'].forEach(function (k) {
                        var el = document.getElementById('fb-extra-' + k);
                        if (el) el.classList.toggle('is-visible', k === type);
                    });
                    composerText.focus();
                });
            });
        }

        // 5. Right Sidebar "What are you planning?" Quick Event Expander
        var planTrigger = document.getElementById('fb-plan-trigger');
        var planExtra = document.getElementById('fb-plan-extra');
        if (planTrigger && planExtra) {
            planTrigger.addEventListener('focus', function () {
                planExtra.style.display = 'block';
            });
        }

        // 6. Feed Stream Interactions: Expand Comments, Focus Comment Box, Instant AJAX Like
        document.querySelectorAll('.js-expand-comments').forEach(function (row) {
            row.addEventListener('click', function () {
                var pid = row.getAttribute('data-post-id');
                document.querySelectorAll('.js-hidden-cmt-' + pid).forEach(function (c) {
                    c.style.display = 'flex';
                });
                row.style.display = 'none';
            });
        });

        document.querySelectorAll('.js-focus-comment').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var target = document.getElementById(btn.getAttribute('data-target'));
                if (target) target.focus();
            });
        });

        document.querySelectorAll('.js-like-form').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                var pid = form.getAttribute('data-post-id');
                var btn = form.querySelector('.js-like-btn');
                var fd = new FormData(form);
                fetch('ajax.php?action=toggle_like', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: fd
                })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (!res.ok) return;
                    if (btn) btn.textContent = res.liked ? 'Unlike' : 'Like';
                    var likesRow = document.getElementById('likes-row-' + pid);
                    if (likesRow) {
                        var txt = likesRow.querySelector('.js-likes-text');
                        if (res.like_count > 0 && txt) {
                            txt.innerHTML = res.sentence_html;
                            likesRow.style.display = 'block';
                        } else {
                            likesRow.style.display = 'none';
                        }
                    }
                }).catch(function () { form.submit(); });
            });
        });

        // 7. Left Sidebar "Friends on Chat" Live Mosaic Filter
        var mosaicFilter = document.getElementById('fb-mosaic-filter');
        if (mosaicFilter) {
            mosaicFilter.addEventListener('input', function () {
                var term = mosaicFilter.value.trim().toLowerCase();
                document.querySelectorAll('#fb-chat-mosaic .fb-mosaic-tile').forEach(function (tile) {
                    var name = (tile.getAttribute('data-user-name') || '').toLowerCase();
                    tile.style.display = (term === '' || name.indexOf(term) !== -1) ? '' : 'none';
                });
            });
        }

        // 8. Confirm prompts
        document.querySelectorAll('form[data-confirm]').forEach(function (f) {
            f.addEventListener('submit', function (e) {
                if (!window.confirm(f.getAttribute('data-confirm') || 'Are you sure?')) {
                    e.preventDefault();
                }
            });
        });

        // 9. Docked Bottom-Right Live 2010 Chat System
        var dock = document.getElementById('fb-chat-dock');
        if (dock) {
            var activePeerId = parseInt(dock.getAttribute('data-default-peer-id') || '0', 10);
            var activePeerName = dock.getAttribute('data-default-peer-name') || '';
            var chatWrap = document.getElementById('fb-active-chat-wrap');
            var chatWin = document.getElementById('fb-chat-window');
            var chatTabBtn = document.getElementById('fb-chat-tab-btn');
            var chatTabLabel = document.getElementById('fb-chat-tab-label');
            var chatPeerLink = document.getElementById('fb-chat-peer-link');
            var chatMessages = document.getElementById('fb-chat-messages');
            var chatForm = document.getElementById('fb-chat-form');
            var chatInput = document.getElementById('fb-chat-input');
            var roster = document.getElementById('fb-chat-roster');
            var rosterBtn = document.getElementById('fb-roster-btn');
            var rosterHdr = document.getElementById('fb-roster-hdr');

            function loadChatHistory(scrollBottom) {
                if (!activePeerId || !chatWin.classList.contains('is-open')) return;
                fetch('ajax.php?action=chat_history&peer_id=' + activePeerId, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (!data.ok) return;
                    if (data.messages.length === 0) {
                        chatMessages.innerHTML = '<div class="fb-muted">Say hi to ' + activePeerName.replace(/[<>&"]/g, '') + '!</div>';
                        return;
                    }
                    var html = '';
                    data.messages.forEach(function (m) {
                        var cls = m.is_me ? 'is-me' : 'is-them';
                        html += '<div class="fb-chat-msg ' + cls + '"><strong>' + m.sender_first + ':</strong> ' + m.body_html + '</div>';
                    });
                    chatMessages.innerHTML = html;
                    if (scrollBottom) {
                        chatMessages.scrollTop = chatMessages.scrollHeight;
                    }
                }).catch(function () {});
            }

            function openChatWith(peerId, peerName) {
                activePeerId = peerId;
                activePeerName = peerName;
                if (chatWrap) chatWrap.style.display = 'block';
                if (chatTabLabel) chatTabLabel.textContent = peerName;
                if (chatPeerLink) {
                    chatPeerLink.textContent = peerName;
                    chatPeerLink.setAttribute('href', 'profile.php?id=' + peerId);
                }
                if (roster) roster.classList.remove('is-open');
                if (chatWin) chatWin.classList.add('is-open');
                loadChatHistory(true);
                if (chatInput) chatInput.focus();
            }

            document.querySelectorAll('.js-open-chat').forEach(function (el) {
                el.addEventListener('click', function () {
                    var uid = parseInt(el.getAttribute('data-user-id') || '0', 10);
                    var uname = el.getAttribute('data-user-name') || 'Friend';
                    if (uid > 0) openChatWith(uid, uname);
                });
            });

            if (chatTabBtn) {
                chatTabBtn.addEventListener('click', function () {
                    chatWin.classList.toggle('is-open');
                    if (chatWin.classList.contains('is-open')) {
                        loadChatHistory(true);
                        chatInput.focus();
                    }
                });
            }

            var minBtn = document.getElementById('fb-chat-minimize');
            if (minBtn) {
                minBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    chatWin.classList.remove('is-open');
                });
            }

            var closeBtn = document.getElementById('fb-chat-close');
            if (closeBtn) {
                closeBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    chatWin.classList.remove('is-open');
                    chatWrap.style.display = 'none';
                });
            }

            if (rosterBtn && roster) {
                rosterBtn.addEventListener('click', function () {
                    roster.classList.toggle('is-open');
                });
            }
            if (rosterHdr && roster) {
                rosterHdr.addEventListener('click', function () {
                    roster.classList.remove('is-open');
                });
            }

            if (chatForm && chatInput) {
                chatForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    var body = chatInput.value.trim();
                    if (!body || !activePeerId) return;
                    chatInput.value = '';
                    var fd = new FormData();
                    fd.append('csrf_token', csrfToken());
                    fd.append('peer_id', String(activePeerId));
                    fd.append('body', body);
                    fetch('ajax.php?action=chat_send', {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        body: fd
                    })
                    .then(function () { loadChatHistory(true); })
                    .catch(function () {});
                });
            }

            // Poll open chat window every 4 seconds for real-time conversation
            setInterval(function () {
                if (chatWin && chatWin.classList.contains('is-open')) {
                    loadChatHistory(false);
                }
            }, 4000);
        }
    });
})();
