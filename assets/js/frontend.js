(function($){
    'use strict';

    var state = { rooms: [], categories: [], fields: [], floorPlans: [], assets: [] };
    var captureState = { file: null, dataUrl: null, ocrResult: null };

    function ajax(action, data) {
        return $.post(IALB.ajax_url, $.extend({action:'ialb_'+action, nonce:IALB.nonce}, data||{}));
    }

    function loadAll() {
        return $.when(
            ajax('rooms_list').then(function(r){state.rooms=r;}),
            ajax('categories_list').then(function(c){state.categories=c;}),
            ajax('floorplans_list').then(function(f){state.floorPlans=f;}),
            ajax('assets_list').then(function(a){state.assets=a;})
        );
    }

    $(function(){
        $(document).on('click', '.ialb-sidebar nav a', function(e){
            e.preventDefault();
            $('.ialb-sidebar nav a').removeClass('active');
            $(this).addClass('active');
            showView($(this).data('view'));
        });
        loadAll().then(function(){ showView('dashboard'); });
    });

    function showView(view) {
        if (view === 'dashboard') renderDashboard();
        else if (view === 'capture') renderCapture();
        else if (view === 'list') renderList();
        else if (view === 'room') renderRoomDetail();
    }

    // ===== DASHBOARD =====
    function renderDashboard() {
        var total = state.assets.length;
        var active = state.assets.filter(function(a){return a.status==='active';}).length;
        var defect = state.assets.filter(function(a){return a.status==='defect';}).length;

        var html =
            '<h1>Dashboard</h1>'+
            '<div class="ialb-stats">'+
                stat('Räume', state.rooms.length, '#3b82f6')+
                stat('Geräte', total, '#10b981')+
                stat('Aktiv', active, '#059669')+
                stat('Defekt', defect, '#ef4444')+
            '</div>';

        if (state.floorPlans.length) {
            html += '<div class="ialb-card"><div class="ialb-row-between"><h2>Grundriss</h2>';
            if (state.floorPlans.length > 1) {
                html += '<select id="fp-select">'+state.floorPlans.map(function(fp){return '<option value="'+fp.id+'">'+fp.building+' - '+fp.floor+'</option>';}).join('')+'</select>';
            }
            html += '</div><div id="fp-viewer"></div></div>';
        }

        html += '<h2>Räume</h2><div class="ialb-grid">';
        state.rooms.forEach(function(r){
            html += '<div class="ialb-card-item" data-goto-room="'+r.id+'"><h3>'+escape(r.name)+'</h3>';
            if (r.building) html += '<p class="ialb-muted">'+escape(r.building)+(r.floor?' - '+escape(r.floor):'')+'</p>';
            html += '<p>'+r.asset_count+' Geräte</p></div>';
        });
        if (!state.rooms.length) html += '<p>Noch keine Räume angelegt.</p>';
        html += '</div>';

        $('#ialb-view').html(html);

        if (state.floorPlans.length) renderFloorPlanViewer(state.floorPlans[0].id);
        $('#fp-select').on('change', function(){ renderFloorPlanViewer(parseInt(this.value)); });
    }

    function renderFloorPlanViewer(planId, highlightRoomId) {
        var plan = state.floorPlans.find(function(p){return p.id==planId;});
        if (!plan) return;
        var rooms = state.rooms.filter(function(r){return r.floor_plan_id==planId && r.pin_x!=null && r.pin_y!=null;});
        var html = '<div class="ialb-fp-wrap ialb-compact"><img src="'+plan.image_url+'" class="ialb-fp-img">';
        rooms.forEach(function(r){
            var cls = 'ialb-pin' + (r.id==highlightRoomId?' highlight':'');
            html += '<button class="'+cls+'" style="left:'+(r.pin_x*100)+'%;top:'+(r.pin_y*100)+'%" data-goto-room="'+r.id+'" title="'+escape(r.name)+' ('+r.asset_count+')"></button>';
        });
        html += '</div>';
        $('#fp-viewer').html(html);
    }

    // Klick auf Raum-Pin oder Raum-Karte -> Raumdetail
    $(document).on('click', '[data-goto-room]', function(){
        state._currentRoom = parseInt($(this).data('goto-room'));
        $('.ialb-sidebar nav a').removeClass('active');
        showView('room');
    });

    function renderRoomDetail() {
        var room = state.rooms.find(function(r){return r.id==state._currentRoom;});
        if (!room) { showView('dashboard'); return; }
        var assets = state.assets.filter(function(a){return a.room_id==room.id;});
        var statusMap = {active:['Aktiv','#10b981'], defect:['Defekt','#ef4444'], retired:['Ausgemustert','#6b7280']};

        var html = '<button class="ialb-back" data-back-dashboard>&larr; Zurück</button>';
        html += '<h1>'+escape(room.name)+'</h1>';
        if (room.building) html += '<p class="ialb-muted">'+escape(room.building)+(room.floor?' - '+escape(room.floor):'')+'</p>';

        if (room.floor_plan_id && room.floor_plan_image) {
            html += '<div class="ialb-card"><h3>Position im Grundriss</h3><div id="room-fp"></div></div>';
        }

        html += '<h2>'+assets.length+' Geräte</h2>';
        html += '<div class="ialb-table-wrap"><table class="ialb-table"><thead><tr><th>Kategorie</th><th>Hersteller/Modell</th><th>SN</th><th>Inventar</th><th>Status</th></tr></thead><tbody>';
        assets.forEach(function(a){
            var s = statusMap[a.status] || statusMap.active;
            html += '<tr><td>'+escape(a.category_name||'')+'</td><td>'+escape((a.manufacturer||'')+' '+(a.model||''))+'</td><td><code>'+escape(a.serial_number||'')+'</code></td><td><code>'+escape(a.inventory_number||'')+'</code></td><td><span class="ialb-badge" style="background:'+s[1]+'">'+s[0]+'</span></td></tr>';
        });
        if (!assets.length) html += '<tr><td colspan="5" style="text-align:center;padding:20px;">Keine Geräte</td></tr>';
        html += '</tbody></table></div>';

        $('#ialb-view').html(html);
        if (room.floor_plan_id && room.floor_plan_image) {
            $('#fp-viewer').remove();
            $('#room-fp').attr('id', 'fp-viewer');
            renderFloorPlanViewer(room.floor_plan_id, room.id);
        }
    }
    $(document).on('click', '[data-back-dashboard]', function(){
        $('.ialb-sidebar nav a[data-view=dashboard]').addClass('active');
        showView('dashboard');
    });

    // ===== CAPTURE =====
    function renderCapture() {
        var html = '<h1>Gerät erfassen</h1>'+
            '<div class="ialb-card"><h3>📷 Foto aufnehmen</h3>'+
                '<div class="ialb-capture-buttons">'+
                    '<button class="ialb-btn" id="cap-camera">Kamera starten</button>'+
                    '<button class="ialb-btn-secondary" id="cap-upload">Foto hochladen</button>'+
                    '<input type="file" accept="image/*" id="cap-file" style="display:none;">'+
                '</div>'+
                '<video id="cap-video" style="display:none;width:100%;max-height:400px;" playsinline autoplay></video>'+
                '<canvas id="cap-canvas" style="display:none;"></canvas>'+
                '<img id="cap-preview" style="display:none;max-width:100%;max-height:300px;">'+
                '<div id="cap-controls" style="display:none;margin-top:10px;">'+
                    '<button class="ialb-btn" id="cap-take">📸 Foto aufnehmen</button>'+
                    '<button class="ialb-btn-secondary" id="cap-stop">Abbrechen</button>'+
                '</div>'+
                '<div id="cap-ocr-status"></div>'+
            '</div>'+
            '<form id="asset-form" class="ialb-card"><h3>Gerätedaten</h3>'+
                '<div class="ialb-form-grid">'+
                    '<label>Raum *<select id="af-room" required><option value="">...</option>'+state.rooms.map(function(r){return '<option value="'+r.id+'">'+escape(r.name)+'</option>';}).join('')+'</select></label>'+
                    '<label>Kategorie *<select id="af-cat" required><option value="">...</option>'+state.categories.map(function(c){return '<option value="'+c.id+'">'+escape(c.name)+'</option>';}).join('')+'</select></label>'+
                    '<label>Seriennummer<input type="text" id="af-sn"></label>'+
                    '<label>Inventarnummer<input type="text" id="af-inv"></label>'+
                    '<label>Hersteller<input type="text" id="af-man"></label>'+
                    '<label>Modell<input type="text" id="af-model"></label>'+
                '</div>'+
                '<div id="af-custom"></div>'+
                '<p><button type="submit" class="ialb-btn">Speichern</button></p>'+
            '</form>';
        $('#ialb-view').html(html);

        $('#af-cat').on('change', loadCustomFields);
    }

    function loadCustomFields() {
        var catId = $('#af-cat').val();
        if (!catId) { $('#af-custom').html(''); return; }
        ajax('fields_list', {category_id:catId}).then(function(fields){
            var html = fields.length ? '<h4>Zusätzliche Felder</h4><div class="ialb-form-grid">' : '';
            fields.forEach(function(f){
                var input;
                if (f.field_type==='select' && f.options_parsed && f.options_parsed.choices) {
                    input = '<select data-cf="'+f.id+'"'+(f.required==1?' required':'')+'><option value="">...</option>'+f.options_parsed.choices.map(function(o){return '<option value="'+escape(o)+'">'+escape(o)+'</option>';}).join('')+'</select>';
                } else {
                    var type = f.field_type==='number'?'number':(f.field_type==='date'?'date':'text');
                    input = '<input type="'+type+'" data-cf="'+f.id+'"'+(f.required==1?' required':'')+'>';
                }
                html += '<label>'+escape(f.name)+(f.required==1?' *':'')+input+'</label>';
            });
            if (fields.length) html += '</div>';
            $('#af-custom').html(html);
        });
    }

    // Kamera
    $(document).on('click', '#cap-camera', function(){
        navigator.mediaDevices.getUserMedia({video:{facingMode:'environment'}}).then(function(stream){
            $('#cap-video').show()[0].srcObject = stream;
            $('#cap-controls').show();
        }).catch(function(){ alert('Kamera nicht verfügbar. Bitte Foto hochladen.'); });
    });
    $(document).on('click', '#cap-stop', stopCamera);
    $(document).on('click', '#cap-upload', function(){ $('#cap-file').click(); });
    $(document).on('change', '#cap-file', function(e){
        var f = e.target.files[0]; if (!f) return;
        captureState.file = f;
        var reader = new FileReader();
        reader.onload = function(ev){ captureState.dataUrl = ev.target.result; showPreview(); };
        reader.readAsDataURL(f);
    });
    $(document).on('click', '#cap-take', function(){
        var v = $('#cap-video')[0], c = $('#cap-canvas')[0];
        c.width = v.videoWidth; c.height = v.videoHeight;
        c.getContext('2d').drawImage(v, 0, 0);
        captureState.dataUrl = c.toDataURL('image/jpeg', 0.9);
        c.toBlob(function(blob){ captureState.file = new File([blob], 'capture.jpg', {type:'image/jpeg'}); }, 'image/jpeg', 0.9);
        stopCamera();
        showPreview();
    });

    function stopCamera() {
        var v = $('#cap-video')[0];
        if (v.srcObject) v.srcObject.getTracks().forEach(function(t){t.stop();});
        $('#cap-video').hide(); $('#cap-controls').hide();
    }

    function showPreview() {
        $('#cap-preview').attr('src', captureState.dataUrl).show();
        runOCR();
    }

    // OCR mit Tesseract.js
    function runOCR() {
        if (!captureState.dataUrl || typeof Tesseract === 'undefined') return;
        $('#cap-ocr-status').html('<div class="ialb-ocr-progress">🔍 Bild wird analysiert... <span id="ocr-pct">0%</span></div>');
        Tesseract.recognize(captureState.dataUrl, 'deu+eng', {
            logger: function(m){ if(m.status==='recognizing text') $('#ocr-pct').text(Math.round(m.progress*100)+'%'); }
        }).then(function(result){
            var text = result.data.text;
            var parsed = parseOCR(text);
            captureState.ocrResult = parsed;
            if (parsed.serial_number) $('#af-sn').val(parsed.serial_number);
            if (parsed.manufacturer) $('#af-man').val(parsed.manufacturer);
            if (parsed.model) $('#af-model').val(parsed.model);
            if (parsed.inventory_number) $('#af-inv').val(parsed.inventory_number);
            $('#cap-ocr-status').html('<div class="ialb-ocr-ok">✓ Daten erkannt und eingetragen</div>');
        }).catch(function(err){
            $('#cap-ocr-status').html('<div class="ialb-ocr-err">OCR-Fehler: '+err.message+'</div>');
        });
    }

    function parseOCR(text) {
        var manufacturers = ['HP','Dell','Lenovo','Samsung','LG','Acer','ASUS','BenQ','Fujitsu','Cisco','Netgear','TP-Link','Brother','Canon','Epson','Xerox','Kyocera','Ricoh','Logitech','Microsoft','Apple','Eizo','NEC','Philips','AOC','ViewSonic'];
        var manufacturer = '';
        var upper = text.toUpperCase();
        for (var i=0; i<manufacturers.length; i++) {
            if (upper.indexOf(manufacturers[i].toUpperCase()) !== -1) { manufacturer = manufacturers[i]; break; }
        }
        function match(patterns) {
            for (var i=0;i<patterns.length;i++) {
                var m = text.match(patterns[i]);
                if (m) return m[1].trim().replace(/\s+/g,'');
            }
            return '';
        }
        return {
            raw_text: text,
            serial_number: match([
                /(?:S\/?N|Serial(?:\s*(?:No|Number|Nr))?)[:\s.#]*([A-Z0-9][A-Z0-9\s\-]{4,30})/i,
                /Seriennummer[:\s.#]*([A-Z0-9][A-Z0-9\s\-]{4,30})/i
            ]),
            model: match([
                /(?:Model|Modell|P\/?N|Part\s*(?:No|Number|Nr))[:\s.#]*([A-Z0-9][A-Z0-9\-\.]{2,30})/i,
                /Produktnummer[:\s.#]*([A-Z0-9][A-Z0-9\-\.]{2,30})/i
            ]),
            inventory_number: match([
                /(?:Inventar(?:nummer|nr|\.?\s*Nr)?|INV)[:\s.#]*([A-Z0-9][\w\-]{2,30})/i,
                /(?:Asset\s*(?:Tag|Nr|No|Number|ID))[:\s.#]*([A-Z0-9][\w\-]{2,30})/i
            ]),
            manufacturer: manufacturer
        };
    }

    // Asset speichern mit Bild-Upload
    $(document).on('submit', '#asset-form', function(e){
        e.preventDefault();
        var roomId = $('#af-room').val(), catId = $('#af-cat').val();
        if (!roomId || !catId) return alert('Raum und Kategorie erforderlich.');

        var fieldValues = [];
        $('#af-custom [data-cf]').each(function(){
            fieldValues.push({custom_field_id: $(this).data('cf'), value: $(this).val()});
        });

        function saveAsset(attachmentId) {
            ajax('assets_save', {
                room_id: roomId, category_id: catId,
                serial_number: $('#af-sn').val(), inventory_number: $('#af-inv').val(),
                manufacturer: $('#af-man').val(), model: $('#af-model').val(),
                status: 'active', attachment_id: attachmentId || 0,
                field_values_json: JSON.stringify(fieldValues)
            }).then(function(){
                alert('Gerät erfasst!');
                captureState = {file:null, dataUrl:null, ocrResult:null};
                loadAll().then(function(){ showView('list'); $('.ialb-sidebar nav a[data-view=list]').addClass('active').siblings().removeClass('active'); });
            });
        }

        if (captureState.file) {
            uploadToMedia(captureState.file).then(saveAsset);
        } else {
            saveAsset(0);
        }
    });

    // Bild per WP media upload API
    function uploadToMedia(file) {
        var fd = new FormData();
        fd.append('action', 'upload-attachment');
        fd.append('name', file.name);
        fd.append('async-upload', file);
        fd.append('_wpnonce', IALB.nonce_media || IALB.nonce);
        return $.ajax({
            url: IALB.ajax_url.replace('admin-ajax.php','async-upload.php'),
            type:'POST', data:fd, processData:false, contentType:false
        }).then(function(res){
            // Fallback: uploaded WP response
            if (typeof res === 'string') {
                var m = res.match(/id=["']?(\d+)/);
                if (m) return parseInt(m[1]);
            }
            return res && res.id ? res.id : 0;
        }).fail(function(){ return 0; });
    }

    // ===== LIST =====
    function renderList() {
        var html = '<h1>Alle Geräte</h1>'+
            '<div class="ialb-filters">'+
                '<input type="text" id="l-search" placeholder="Suche...">'+
                '<select id="l-room"><option value="">Alle Räume</option>'+state.rooms.map(function(r){return '<option value="'+r.id+'">'+escape(r.name)+'</option>';}).join('')+'</select>'+
                '<select id="l-cat"><option value="">Alle Kategorien</option>'+state.categories.map(function(c){return '<option value="'+c.id+'">'+escape(c.name)+'</option>';}).join('')+'</select>'+
                '<select id="l-status"><option value="">Alle Status</option><option value="active">Aktiv</option><option value="defect">Defekt</option><option value="retired">Ausgemustert</option></select>'+
            '</div>'+
            '<div class="ialb-table-wrap"><table class="ialb-table"><thead><tr><th>Raum</th><th>Kategorie</th><th>Hersteller/Modell</th><th>SN</th><th>Inventar</th><th>Status</th></tr></thead><tbody id="l-tbody"></tbody></table></div>';
        $('#ialb-view').html(html);
        $('#l-search, #l-room, #l-cat, #l-status').on('input change', loadList);
        loadList();
    }
    function loadList() {
        ajax('assets_list', {
            search: $('#l-search').val(), room_id: $('#l-room').val(),
            category_id: $('#l-cat').val(), status: $('#l-status').val()
        }).then(function(assets){
            var statusMap = {active:['Aktiv','#10b981'], defect:['Defekt','#ef4444'], retired:['Ausgemustert','#6b7280']};
            var html = assets.map(function(a){
                var s = statusMap[a.status] || statusMap.active;
                return '<tr><td>'+escape(a.room_name||'')+'</td><td>'+escape(a.category_name||'')+'</td><td>'+escape((a.manufacturer||'')+' '+(a.model||''))+'</td><td><code>'+escape(a.serial_number||'')+'</code></td><td><code>'+escape(a.inventory_number||'')+'</code></td><td><span class="ialb-badge" style="background:'+s[1]+'">'+s[0]+'</span></td></tr>';
            }).join('');
            if (!assets.length) html = '<tr><td colspan="6" style="text-align:center;padding:20px;">Keine Geräte</td></tr>';
            $('#l-tbody').html(html);
        });
    }

    // Helpers
    function stat(label, value, color) {
        return '<div class="ialb-stat" style="border-left:4px solid '+color+'"><div class="ialb-stat-value">'+value+'</div><div class="ialb-stat-label">'+label+'</div></div>';
    }
    function escape(str) { return String(str==null?'':str).replace(/[&<>"']/g, function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];}); }

})(jQuery);
