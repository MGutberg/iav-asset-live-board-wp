<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap ialb-wrap">
    <h1>Räume verwalten</h1>

    <div class="ialb-card">
        <h2>Grundrisse</h2>
        <div id="ialb-fp-list"></div>
        <h3 style="margin-top:20px;">Neuer Grundriss</h3>
        <div class="ialb-form-row">
            <label>Gebäude: <input type="text" id="ialb-fp-building" /></label>
            <label>Etage: <input type="text" id="ialb-fp-floor" placeholder="EG, 1. OG..." /></label>
            <button type="button" class="button" id="ialb-fp-pick">Bild wählen</button>
            <span id="ialb-fp-img-name" class="ialb-muted"></span>
            <button type="button" class="button button-primary" id="ialb-fp-upload">Hochladen</button>
        </div>
    </div>

    <div class="ialb-card">
        <div class="ialb-row-between">
            <h2>Räume</h2>
            <button type="button" class="button button-primary" id="ialb-room-new">Neuer Raum</button>
        </div>
        <div id="ialb-room-form" style="display:none;"></div>
        <table class="wp-list-table widefat fixed striped">
            <thead><tr><th>Name</th><th>Gebäude</th><th>Etage</th><th>Grundriss</th><th>Geräte</th><th></th></tr></thead>
            <tbody id="ialb-rooms-tbody"></tbody>
        </table>
    </div>
</div>

<script>
jQuery(function($){
    var floorPlans = [], rooms = [], fpAttachmentId = 0;

    function ajax(action, data, cb) {
        $.post(IALB.ajax_url, $.extend({action:'ialb_'+action, nonce:IALB.nonce}, data||{}), cb);
    }

    function load() {
        ajax('floorplans_list', {}, function(fps){ floorPlans = fps; renderFPList(); });
        ajax('rooms_list', {}, function(rs){ rooms = rs; renderRooms(); });
    }
    load();

    function renderFPList() {
        if (!floorPlans.length) { $('#ialb-fp-list').html('<p class="ialb-muted">Keine Grundrisse vorhanden.</p>'); return; }
        var html = '<div class="ialb-fp-grid">';
        floorPlans.forEach(function(fp){
            html += '<div class="ialb-fp-item"><img src="'+fp.image_url+'"><p>'+fp.building+' - '+fp.floor+'</p><button type="button" class="button-link" data-del-fp="'+fp.id+'">Löschen</button></div>';
        });
        html += '</div>';
        $('#ialb-fp-list').html(html);
    }

    // Media Library Picker für Grundriss
    $('#ialb-fp-pick').on('click', function(e){
        e.preventDefault();
        var frame = wp.media({ title:'Grundriss-Bild', multiple:false, library:{type:'image'} });
        frame.on('select', function(){
            var att = frame.state().get('selection').first().toJSON();
            fpAttachmentId = att.id;
            $('#ialb-fp-img-name').text(att.filename);
        });
        frame.open();
    });

    $('#ialb-fp-upload').on('click', function(){
        var b = $('#ialb-fp-building').val(), f = $('#ialb-fp-floor').val();
        if (!b || !f || !fpAttachmentId) return alert('Bitte alle Felder ausfüllen.');
        ajax('floorplans_save', {building:b, floor:f, attachment_id:fpAttachmentId}, function(){
            $('#ialb-fp-building,#ialb-fp-floor').val(''); $('#ialb-fp-img-name').text(''); fpAttachmentId=0;
            load();
        });
    });

    $(document).on('click', '[data-del-fp]', function(){
        if (!confirm('Grundriss löschen?')) return;
        ajax('floorplans_delete', {id:$(this).data('del-fp')}, load);
    });

    function renderRooms() {
        var tbody = $('#ialb-rooms-tbody').empty();
        rooms.forEach(function(r){
            var fpLabel = r.floor_plan_id ? '<span style="color:green">Pin gesetzt</span>' : '-';
            tbody.append('<tr><td><b>'+r.name+'</b></td><td>'+r.building+'</td><td>'+r.floor+'</td><td>'+fpLabel+'</td><td>'+r.asset_count+'</td><td><button type="button" class="button-link" data-edit="'+r.id+'">Bearbeiten</button> | <button type="button" class="button-link" data-del="'+r.id+'">Löschen</button></td></tr>');
        });
    }

    function roomForm(room) {
        room = room || {name:'', building:'', floor:'', description:'', floor_plan_id:null, pin_x:null, pin_y:null};
        var id = room.id || 0;
        var fpOpts = '<option value="">Kein Grundriss</option>' + floorPlans.map(function(fp){
            return '<option value="'+fp.id+'"'+(fp.id==room.floor_plan_id?' selected':'')+'>'+fp.building+' - '+fp.floor+'</option>';
        }).join('');
        var html =
            '<h3>'+(id?'Raum bearbeiten':'Neuer Raum')+'</h3>'+
            '<div class="ialb-form-grid">'+
                '<label>Name *<input type="text" id="rf-name" value="'+(room.name||'')+'"></label>'+
                '<label>Gebäude<input type="text" id="rf-building" value="'+(room.building||'')+'"></label>'+
                '<label>Etage<input type="text" id="rf-floor" value="'+(room.floor||'')+'"></label>'+
                '<label>Beschreibung<input type="text" id="rf-desc" value="'+(room.description||'')+'"></label>'+
                '<label class="ialb-full">Grundriss<select id="rf-fp">'+fpOpts+'</select></label>'+
            '</div>'+
            '<div id="rf-pin-wrap"></div>'+
            '<p><button type="button" class="button button-primary" id="rf-save">Speichern</button> <button type="button" class="button" id="rf-cancel">Abbrechen</button></p>';
        $('#ialb-room-form').html(html).show();
        $('#rf-name').data('id', id);
        $('#rf-name').data('pin_x', room.pin_x);
        $('#rf-name').data('pin_y', room.pin_y);
        renderPinSelector(room.floor_plan_id, room.pin_x, room.pin_y);
        $('#rf-fp').on('change', function(){
            $('#rf-name').data('pin_x', null); $('#rf-name').data('pin_y', null);
            renderPinSelector(this.value, null, null);
        });
    }

    function renderPinSelector(fpId, px, py) {
        var fp = floorPlans.find(function(f){return f.id==fpId;});
        if (!fp) { $('#rf-pin-wrap').html(''); return; }
        var html = '<p class="ialb-muted">Klicke auf den Grundriss um die Position des Raums zu markieren</p>'+
            '<div class="ialb-pin-selector"><img src="'+fp.image_url+'" id="pin-img">';
        if (px!=null && py!=null) html += pinHtml(px, py);
        html += '</div>';
        $('#rf-pin-wrap').html(html);
        $('.ialb-pin-selector').off('click').on('click', function(e){
            var rect = this.getBoundingClientRect();
            var x = (e.clientX - rect.left) / rect.width;
            var y = (e.clientY - rect.top) / rect.height;
            $('#rf-name').data('pin_x', x); $('#rf-name').data('pin_y', y);
            $(this).find('.ialb-pin-marker').remove();
            $(this).append(pinHtml(x, y));
        });
    }

    function pinHtml(x, y) {
        return '<div class="ialb-pin-marker" style="left:'+(x*100)+'%;top:'+(y*100)+'%">&#128205;</div>';
    }

    $('#ialb-room-new').on('click', function(){ roomForm(); });
    $(document).on('click', '[data-edit]', function(){
        var id = $(this).data('edit');
        var r = rooms.find(function(rr){return rr.id==id;});
        roomForm(r);
    });
    $(document).on('click', '[data-del]', function(){
        if (!confirm('Raum löschen? Alle Geräte werden ebenfalls gelöscht.')) return;
        ajax('rooms_delete', {id:$(this).data('del')}, load);
    });
    $(document).on('click', '#rf-save', function(){
        var data = {
            id: $('#rf-name').data('id'),
            name: $('#rf-name').val(),
            building: $('#rf-building').val(),
            floor: $('#rf-floor').val(),
            description: $('#rf-desc').val(),
            floor_plan_id: $('#rf-fp').val(),
            pin_x: $('#rf-name').data('pin_x'),
            pin_y: $('#rf-name').data('pin_y'),
        };
        if (!data.name) return alert('Name erforderlich.');
        ajax('rooms_save', data, function(){
            $('#ialb-room-form').hide();
            load();
        });
    });
    $(document).on('click', '#rf-cancel', function(){ $('#ialb-room-form').hide(); });
});
</script>
