<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap ialb-wrap">
    <h1>Alle Geräte</h1>
    <div class="ialb-card">
        <div class="ialb-row-between ialb-filters">
            <input type="text" id="a-search" placeholder="Suche: SN, Inventar, Hersteller...">
            <select id="a-room"><option value="">Alle Räume</option></select>
            <select id="a-cat"><option value="">Alle Kategorien</option></select>
            <select id="a-status"><option value="">Alle Status</option><option value="active">Aktiv</option><option value="defect">Defekt</option><option value="retired">Ausgemustert</option></select>
        </div>
        <table class="wp-list-table widefat fixed striped">
            <thead><tr><th>Raum</th><th>Kategorie</th><th>Hersteller/Modell</th><th>SN</th><th>Inventar</th><th>Status</th><th></th></tr></thead>
            <tbody id="a-tbody"></tbody>
        </table>
        <p id="a-count" class="ialb-muted"></p>
    </div>
</div>

<script>
jQuery(function($){
    function ajax(a, d, cb) { $.post(IALB.ajax_url, $.extend({action:'ialb_'+a, nonce:IALB.nonce}, d||{}), cb); }

    ajax('rooms_list', {}, function(rs){ rs.forEach(function(r){ $('#a-room').append('<option value="'+r.id+'">'+r.name+'</option>'); }); });
    ajax('categories_list', {}, function(cs){ cs.forEach(function(c){ $('#a-cat').append('<option value="'+c.id+'">'+c.name+'</option>'); }); });

    function load() {
        ajax('assets_list', {
            search: $('#a-search').val(), room_id: $('#a-room').val(),
            category_id: $('#a-cat').val(), status: $('#a-status').val()
        }, render);
    }
    $('#a-search, #a-room, #a-cat, #a-status').on('input change', load);
    load();

    function render(assets) {
        var tbody = $('#a-tbody').empty();
        var statusMap = {active:'Aktiv', defect:'Defekt', retired:'Ausgemustert'};
        assets.forEach(function(a){
            tbody.append('<tr><td>'+a.room_name+'</td><td>'+a.category_name+'</td><td>'+(a.manufacturer||'')+' '+(a.model||'')+'</td><td><code>'+(a.serial_number||'')+'</code></td><td><code>'+(a.inventory_number||'')+'</code></td><td>'+(statusMap[a.status]||a.status)+'</td><td><button type="button" class="button-link" data-del="'+a.id+'">Löschen</button></td></tr>');
        });
        $('#a-count').text(assets.length + ' Geräte');
    }

    $(document).on('click', '[data-del]', function(){
        if (!confirm('Gerät löschen?')) return;
        ajax('assets_delete', {id:$(this).data('del')}, load);
    });
});
</script>
