<?php
/**
 * Plugin Name: Epix Media Manager
 * Description: Custom media management for EpixReader (Posters, Covers, Galleries).
 * Version: 1.0.0
 * Author: Hex0n3
 */

defined('ABSPATH') || exit;

class Epix_Media_Manager {
    public function __construct() {
        add_action('init', [$this, 'register_meta']);
        
        // AJAX Endpoints
        add_action('wp_ajax_epix_media_get', [$this, 'ajax_get_media']);
        add_action('wp_ajax_epix_media_upload', [$this, 'ajax_upload_media']);
        
        // Inject UI into Epix dashboard
        add_action('wp_footer', [$this, 'inject_media_ui'], 999);
    }

    /**
     * 🧩 Register custom meta fields
     */
    public function register_meta() {
        $auth_cb = function() { return current_user_can('edit_posts'); };

        register_post_meta('series', '_epix_series_cover_id', [
            'show_in_rest' => true, 'single' => true, 'type' => 'integer', 'auth_callback' => $auth_cb
        ]);

        register_post_meta('series', '_epix_series_gallery', [
            'show_in_rest' => ['schema' => ['type' => 'array', 'items' => ['type' => 'integer']]],
            'single' => true, 'type' => 'array', 'auth_callback' => $auth_cb
        ]);
    }

    /**
     * 📥 AJAX: Get Media Library
     */
    public function ajax_get_media() {
        check_ajax_referer('epix_media_nonce', 'nonce');
        if (!current_user_can('upload_files')) wp_send_json_error('Unauthorized');

        $search = sanitize_text_field($_POST['search'] ?? '');
        $page   = absint($_POST['page'] ?? 1);
        $per_page = 40;

        $args = [
            'post_type'      => 'attachment',
            'post_mime_type' => 'image',
            'post_status'    => 'inherit',
            'posts_per_page' => $per_page,
            'paged'          => $page,
            's'              => $search,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ];

        $query = new \WP_Query($args);
        $items = [];

        foreach ($query->posts as $post) {
            $items[] = [
                'id'  => $post->ID,
                'url' => wp_get_attachment_image_url($post->ID, 'medium'),
                'full'=> wp_get_attachment_image_url($post->ID, 'full'),
            ];
        }

        wp_send_json_success(['items' => $items, 'more' => $page < $query->max_num_pages]);
    }

    /**
     * 📤 AJAX: Upload Media
     */
    public function ajax_upload_media() {
        check_ajax_referer('epix_media_nonce', 'nonce');
        if (!current_user_can('upload_files')) wp_send_json_error('Unauthorized');
        if (empty($_FILES['file'])) wp_send_json_error('No file uploaded.');

        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');

        $attachment_id = media_handle_upload('file', 0);

        if (is_wp_error($attachment_id)) {
            wp_send_json_error($attachment_id->get_error_message());
        }

        wp_send_json_success([
            'id'  => $attachment_id,
            'url' => wp_get_attachment_image_url($attachment_id, 'medium'),
            'full'=> wp_get_attachment_image_url($attachment_id, 'full'),
        ]);
    }

    /**
     * 🎨 Inject UI and Scripts into the Footer
     */
    public function inject_media_ui() {
        if (strpos($_SERVER['REQUEST_URI'], '/dashboard/') === false) return;
        
        $nonce = wp_create_nonce('epix_media_nonce');
        $ajax  = admin_url('admin-ajax.php');
        ?>
        <style>
            @keyframes emmFadeIn { from { opacity: 0; } to { opacity: 1; } }
            @keyframes emmSlideUp { from { opacity: 0; transform: translateY(20px) scale(0.98); } to { opacity: 1; transform: translateY(0) scale(1); } }
            
            #emm-modal { position: fixed; inset: 0; z-index: 99999; display: none; align-items: center; justify-content: center; background: rgba(10,11,16,0.92); backdrop-filter: blur(12px); font-family: 'DM Sans', sans-serif; animation: emmFadeIn 0.3s ease; }
            #emm-modal.emm-open { display: flex; }
            
            .emm-content { 
                width: 94%; max-width: 1300px; height: 88vh; 
                background: #13151f; border: 1px solid rgba(255,255,255,0.08); 
                border-radius: 24px; overflow: hidden; display: flex; flex-direction: column; 
                box-shadow: 0 40px 100px -20px rgba(0,0,0,0.7); 
                animation: emmSlideUp 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            }
            
            .emm-header { padding: 24px 32px; border-bottom: 1px solid rgba(255,255,255,0.07); display: flex; align-items: center; justify-content: space-between; background: rgba(255,255,255,0.02); }
            .emm-body { flex: 1; display: grid; grid-template-columns: 280px 1fr; overflow: hidden; }
            .emm-sidebar { border-right: 1px solid rgba(255,255,255,0.07); padding: 32px 24px; background: rgba(0,0,0,0.15); display: flex; flex-direction: column; gap: 24px; }
            .emm-grid { padding: 32px; overflow-y: auto; display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 20px; align-content: start; }
            
            .emm-item { 
                aspect-ratio: 1; border-radius: 16px; border: 2px solid transparent; 
                overflow: hidden; cursor: pointer; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); 
                position: relative; background: rgba(255,255,255,0.03);
            }
            .emm-item img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s ease; }
            .emm-item:hover { border-color: #7c6ff7; }
            .emm-item:hover img { transform: scale(1.1); }
            .emm-item.emm-selected { border-color: #2dd4bf; transform: scale(0.95); }
            .emm-item.emm-selected::after { 
                content: '✓'; position: absolute; inset: 0; background: rgba(45,212,191,0.2); 
                display: flex; align-items: center; justify-content: center; color: #fff; 
                font-size: 32px; font-weight: 900; backdrop-filter: blur(2px);
            }
            
            .emm-footer { padding: 20px 32px; border-top: 1px solid rgba(255,255,255,0.07); display: flex; align-items: center; justify-content: flex-end; gap: 16px; background: rgba(255,255,255,0.02); }
            
            .emm-input { width: 100%; background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 12px; padding: 12px 16px 12px 42px; color: #fff; font-size: 14px; outline: none; transition: 0.3s; }
            .emm-input:focus { border-color: #7c6ff7; background: rgba(124,111,247,0.08); box-shadow: 0 0 0 4px rgba(124,111,247,0.15); }
            
            .emm-btn { display: inline-flex; align-items: center; justify-content: center; gap: 10px; padding: 12px 24px; border-radius: 12px; font-size: 14px; font-weight: 700; cursor: pointer; border: none; transition: 0.3s; }
            .emm-btn-primary { background: linear-gradient(135deg, #7c6ff7, #6457e8); color: #fff; box-shadow: 0 8px 20px -6px rgba(124,111,247,0.4); }
            .emm-btn-primary:hover { transform: translateY(-2px); box-shadow: 0 12px 24px -6px rgba(124,111,247,0.6); }
            .emm-btn-secondary { background: rgba(255,255,255,0.04); color: #94a3b8; border: 1px solid rgba(255,255,255,0.08); backdrop-filter: blur(4px); }
            .emm-btn-secondary:hover { background: rgba(239,68,68,0.1); color: #f87171; border-color: rgba(239,68,68,0.3); transform: translateY(-2px); box-shadow: 0 4px 12px rgba(239,68,68,0.15); }
            
            #emm-upload-zone { border: 2px dashed rgba(255,255,255,0.12); border-radius: 20px; padding: 40px 24px; text-align: center; cursor: pointer; transition: 0.3s; background: rgba(255,255,255,0.01); }
            #emm-upload-zone:hover { border-color: #7c6ff7; background: rgba(124,111,247,0.04); }
            #emm-upload-zone.dragover { border-color: #2dd4bf; background: rgba(45,212,191,0.04); transform: scale(1.02); }
            
            .emm-scrollbar::-webkit-scrollbar { width: 6px; }
            .emm-scrollbar::-webkit-scrollbar-track { background: transparent; }
            .emm-scrollbar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 10px; }
            .emm-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(255,255,255,0.2); }
        </style>

        <div id="emm-modal">
            <div class="emm-content">
                <div class="emm-header">
                    <div style="display:flex; align-items:center; gap:16px;">
                        <div style="width:44px; height:44px; border-radius:14px; background:linear-gradient(135deg, rgba(124,111,247,0.2), rgba(45,212,191,0.2)); color:#7c6ff7; display:flex; align-items:center; justify-content:center; box-shadow: 0 4px 12px rgba(0,0,0,0.2);">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
                        </div>
                        <div>
                            <h3 style="font-size:18px; font-weight:800; color:#fff; margin:0; letter-spacing:-0.02em;">Media Explorer</h3>
                            <p style="font-size:13px; color:#64748b; margin:0; font-weight:500;">Premium series assets manager</p>
                        </div>
                    </div>
                    <button type="button" onclick="emmClose()" style="width:40px; height:40px; border-radius:12px; background:rgba(255,255,255,0.05); border:none; color:#64748b; cursor:pointer; display:flex; align-items:center; justify-content:center; transition:0.2s;" onmouseover="this.style.background='rgba(239,68,68,0.1)';this.style.color='#f87171'" onmouseout="this.style.background='rgba(255,255,255,0.05)';this.style.color='#64748b'">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    </button>
                </div>
                <div class="emm-body">
                    <aside class="emm-sidebar">
                        <div id="emm-upload-zone" onclick="document.getElementById('emm-file').click()">
                            <div style="width:48px; height:48px; border-radius:50%; background:rgba(124,111,247,0.1); display:flex; align-items:center; justify-content:center; margin:0 auto 16px;">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#7c6ff7" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                            </div>
                            <div style="font-size:15px; font-weight:800; color:#fff; margin-bottom:6px;">Upload Media</div>
                            <div style="font-size:12px; color:#64748b; line-height:1.5;">Drop images here or click to browse</div>
                            <input type="file" id="emm-file" multiple accept="image/*" style="display:none;">
                        </div>
                        <div style="position:relative;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2.5" stroke-linecap="round" style="position:absolute; left:14px; top:50%; transform:translateY(-50%);"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                            <input type="text" id="emm-search" class="emm-input" placeholder="Search assets...">
                        </div>
                        
                        <div id="emm-upload-progress" style="display:none; flex-direction:column; gap:10px; margin-top:auto; padding:20px; background:rgba(45,212,191,0.05); border:1px solid rgba(45,212,191,0.1); border-radius:16px;">
                            <div style="display:flex; justify-content:space-between; align-items:center;">
                                <span style="font-size:12px; font-weight:800; color:#2dd4bf; text-transform:uppercase; letter-spacing:0.04em;">Processing...</span>
                                <span id="emm-up-count" style="font-size:14px; font-weight:800; color:#2dd4bf;">0</span>
                            </div>
                            <div style="height:6px; background:rgba(255,255,255,0.08); border-radius:10px; overflow:hidden;">
                                <div id="emm-up-bar" style="height:100%; width:0%; background:#2dd4bf; transition:width 0.3s cubic-bezier(0.4, 0, 0.2, 1); box-shadow: 0 0 12px rgba(45,212,191,0.4);"></div>
                            </div>
                        </div>
                    </aside>
                    <div id="emm-grid" class="emm-grid emm-scrollbar">
                        <!-- Loaded dynamically -->
                    </div>
                </div>
                <div class="emm-footer">
                    <div id="emm-selection-count" style="margin-right:auto; font-size:14px; color:#64748b; font-weight:700; background:rgba(255,255,255,0.03); padding:8px 16px; border-radius:10px;">0 assets selected</div>
                    <button type="button" onclick="emmClose()" class="emm-btn emm-btn-secondary" style="min-width:110px;">Cancel</button>
                    <button type="button" onclick="emmConfirm()" class="emm-btn emm-btn-primary" style="min-width:160px;">Insert into Post</button>
                </div>
            </div>
        </div>        </div>

        <script>
        const emm = {
            nonce: '<?php echo esc_js($nonce); ?>',
            ajax: '<?php echo esc_js($ajax); ?>',
            target: null, // 'poster', 'cover', 'gallery'
            multi: false,
            page: 1,
            search: '',
            loading: false,
            hasMore: true,
            selected: [] // Array of {id, url, full}
        };

        const emmModal = document.getElementById('emm-modal');
        const emmGrid = document.getElementById('emm-grid');
        const emmSearch = document.getElementById('emm-search');
        const emmCount = document.getElementById('emm-selection-count');
        const emmUploadZone = document.getElementById('emm-upload-zone');
        const emmFileInput = document.getElementById('emm-file');

        window.openMediaPicker = (target) => {
            emm.target = target;
            emm.multi = (target === 'gallery');
            emm.selected = [];
            emm.page = 1;
            emm.search = '';
            emm.hasMore = true;
            emmSearch.value = '';
            emmGrid.innerHTML = '';
            updateSelectionUI();
            emmModal.classList.add('emm-open');
            loadEmmItems();
        };

        window.emmClose = () => {
            emmModal.classList.remove('emm-open');
        };

        // Close on ESC
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && emmModal.classList.contains('emm-open')) {
                emmClose();
            }
        });

        // EXPOSED GLOBAL FUNCTIONS FOR THE UI
        window.selectPoster  = () => openMediaPicker('poster');
        window.selectLogo    = () => openMediaPicker('logo');
        window.selectCover   = () => openMediaPicker('cover');
        window.selectGallery = () => openMediaPicker('gallery');

        const loadEmmItems = () => {
            if (emm.loading) return;
            emm.loading = true;
            
            const formData = new FormData();
            formData.append('action', 'epix_media_get');
            formData.append('nonce', emm.nonce);
            formData.append('search', emm.search);
            formData.append('page', emm.page);

            fetch(emm.ajax, { method: 'POST', body: formData })
                .then(r => r.json())
                .then(res => {
                    emm.loading = false;
                    if (res.success) {
                        res.data.items.forEach(item => {
                            const div = document.createElement('div');
                            div.className = 'emm-item';
                            div.innerHTML = `<img src="${item.url}" loading="lazy">`;
                            div.onclick = () => toggleEmmSelection(div, item);
                            emmGrid.appendChild(div);
                        });
                        emm.hasMore = res.data.more;
                    }
                });
        };

        const toggleEmmSelection = (el, item) => {
            if (!emm.multi) {
                document.querySelectorAll('.emm-item.emm-selected').forEach(x => x.classList.remove('emm-selected'));
                emm.selected = [item];
                el.classList.add('emm-selected');
            } else {
                const idx = emm.selected.findIndex(x => x.id === item.id);
                if (idx > -1) {
                    emm.selected.splice(idx, 1);
                    el.classList.remove('emm-selected');
                } else {
                    emm.selected.push(item);
                    el.classList.add('emm-selected');
                }
            }
            updateSelectionUI();
        };

        const updateSelectionUI = () => {
            emmCount.textContent = `${emm.selected.length} selected`;
        };

        window.emmConfirm = () => {
            if (!emm.selected.length) { emmClose(); return; }
            
            const isGallery = (emm.target === 'gallery');

            if (emm.target === 'poster') {
                const item = emm.selected[0];
                const wrap = document.getElementById('poster-preview-wrap');
                if (wrap) {
                    wrap.innerHTML = `<img src="${item.full}" style="width:100%; height:100%; object-fit:cover;">
                                     <button type="button" class="remove-media-btn" onclick="event.stopPropagation(); removeMedia('poster')"><i data-lucide="x"></i></button>`;
                }
                const inp = document.getElementById('featured_image_id');
                if (inp) inp.value = item.id;
                if (window.lucide) lucide.createIcons();
            } else if (emm.target === 'logo') {
                const item = emm.selected[0];
                const wrap = document.getElementById('logo-preview-wrap');
                if (wrap) {
                    wrap.innerHTML = `<img src="${item.full}" style="width:100%; height:100%; object-fit:cover;">
                                     <button type="button" class="remove-media-btn" onclick="event.stopPropagation(); removeMedia('logo')"><i data-lucide="x"></i></button>`;
                }
                const inp = document.getElementById('logo_id');
                if (inp) inp.value = item.id;
                if (window.lucide) lucide.createIcons();
            } else if (emm.target === 'cover') {
                const item = emm.selected[0];
                const wrap = document.getElementById('cover-preview-wrap');
                if (wrap) {
                    wrap.innerHTML = `<img src="${item.full}" style="width:100%; height:100%; object-fit:cover;">
                                     <button type="button" class="remove-media-btn" onclick="event.stopPropagation(); removeMedia('cover')"><i data-lucide="x"></i></button>`;
                }
                const id_names = ['cover_image_id', 'cover_id'];
                id_names.forEach(id => {
                    const inp = document.getElementById(id);
                    if (inp) inp.value = item.id;
                });
                if (window.lucide) lucide.createIcons();
            } else if (isGallery) {
                const container = document.getElementById('gallery-container') || document.getElementById('gallery-items-dash');
                if (container) {
                    // Remove Empty state if exists
                    const empty = document.getElementById('gallery-empty');
                    if (empty) empty.remove();

                    emm.selected.forEach(item => {
                        if (document.querySelector(`.gallery-item-dash[data-id="${item.id}"]`)) return;
                        const div = document.createElement('div');
                        div.className = 'gallery-item-dash';
                        div.dataset.id = item.id;
                        div.style = 'position:relative; aspect-ratio:1; background:rgba(255,255,255,0.02); border:1px solid rgba(255,255,255,0.1); border-radius:10px; overflow:hidden;';
                        div.innerHTML = `<img src="${item.url}" style="width:100%; height:100%; object-fit:cover;">
                                        <input type="hidden" name="gallery_ids[]" value="${item.id}">
                                        <button type="button" onclick="this.parentElement.remove()" style="position:absolute; top:4px; right:4px; width:22px; height:22px; border-radius:50%; background:rgba(0,0,0,0.6); color:#fff; border:none; display:flex; align-items:center; justify-content:center; font-size:14px; cursor:pointer;">×</button>`;
                        container.appendChild(div);
                    });
                }
            }
            emmClose();
        };

        // Upload Logic
        const handleEmmUpload = (files) => {
            if (!files.length) return;
            const progress = document.getElementById('emm-upload-progress');
            const bar = document.getElementById('emm-up-bar');
            const cTxt = document.getElementById('emm-up-count');
            
            progress.style.display = 'flex';
            cTxt.textContent = files.length;
            
            let completed = 0;
            
            Array.from(files).forEach(file => {
                const fd = new FormData();
                fd.append('action', 'epix_media_upload');
                fd.append('nonce', emm.nonce);
                fd.append('file', file);

                fetch(emm.ajax, { method: 'POST', body: fd })
                    .then(r => r.json())
                    .then(res => {
                        completed++;
                        bar.style.width = `${(completed / files.length) * 100}%`;
                        
                        if (res.success) {
                            // Prepend to grid
                            const div = document.createElement('div');
                            div.className = 'emm-item';
                            div.innerHTML = `<img src="${res.data.url}" loading="lazy">`;
                            div.onclick = () => toggleEmmSelection(div, res.data);
                            emmGrid.insertBefore(div, emmGrid.firstChild);
                        }
                        
                        if (completed === files.length) {
                            setTimeout(() => { progress.style.display = 'none'; bar.style.width = '0%'; }, 1000);
                        }
                    });
            });
        };

        emmFileInput.addEventListener('change', e => {
            handleEmmUpload(e.target.files);
            e.target.value = ''; // reset
        });

        emmUploadZone.addEventListener('dragover', e => {
            e.preventDefault();
            emmUploadZone.classList.add('dragover');
        });
        emmUploadZone.addEventListener('dragleave', e => {
            emmUploadZone.classList.remove('dragover');
        });
        emmUploadZone.addEventListener('drop', e => {
            e.preventDefault();
            emmUploadZone.classList.remove('dragover');
            handleEmmUpload(e.dataTransfer.files);
        });

        // Search & Scroll
        let emmSearchTimer;
        emmSearch.addEventListener('input', e => {
            clearTimeout(emmSearchTimer);
            emmSearchTimer = setTimeout(() => {
                emm.search = e.target.value;
                emm.page = 1;
                emmGrid.innerHTML = '';
                loadEmmItems();
            }, 500);
        });

        emmGrid.addEventListener('scroll', e => {
            if (!emm.hasMore || emm.loading) return;
            if (e.target.scrollTop + e.target.clientHeight >= e.target.scrollHeight - 50) {
                emm.page++;
                loadEmmItems();
            }
        });

        window.removeMedia = (type) => {
            const input = document.getElementById(type === 'poster' ? 'featured_image_id' : (type === 'logo' ? 'logo_id' : (type === 'cover' ? 'cover_id' : '')));
            if (!input && type === 'cover') {
                const alt_id = document.getElementById('cover_image_id');
                if (alt_id) alt_id.value = '0';
            } else if (input) {
                input.value = '0';
            }
            const wrap  = document.getElementById(type + '-preview-wrap');
            if (!wrap) return;
            
            const labels = { logo: 'Logo', poster: 'Poster', cover: 'Cover' };
            const icons  = { logo: 'camera', poster: 'plus-circle', cover: 'image-plus' };
            
            wrap.innerHTML = `<div class="media-placeholder">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-${icons[type] || 'image'}"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
                                <span>Upload ${labels[type]}</span>
                            </div>`;
            if (window.lucide) lucide.createIcons();
        };
        </script>
        <?php
    }
}

// 🚀 Boot
new Epix_Media_Manager();
