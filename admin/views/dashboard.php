<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap ialb-wrap">
    <h1 class="ialb-brand">
        IAV ASSET LIVE BOARD
        <span class="ialb-pulse"><span class="ialb-pulse-ring"></span><span class="ialb-pulse-dot"></span></span>
    </h1>

    <div class="ialb-stats" id="ialb-stats"></div>

    <div id="ialb-floorplan-section" class="ialb-card" style="display:none;">
        <div class="ialb-row-between">
            <h2>Grundriss</h2>
            <select id="ialb-fp-select" style="width:220px;flex:0 0 auto"></select>
        </div>
        <div id="ialb-fp-viewer"></div>
    </div>

    <h2>Räume</h2>
    <div id="ialb-rooms-grid" class="ialb-grid"></div>
</div>

<script>
jQuery(function($){
    function ajax(action, data, cb) {
        $.post(IALB.ajax_url, $.extend({action:'ialb_'+action, nonce:IALB.nonce}, data||{}), cb);
    }

    ajax('rooms_list', {}, function(rooms){
        ajax('assets_list', {}, function(assets){
            ajax('floorplans_list', {}, function(plans){
                renderStats(rooms, assets);
                renderFloorPlans(plans, rooms);
                renderRooms(rooms);
            });
        });
    });

    function renderStats(rooms, assets) {
        var total = assets.length;
        var active = assets.filter(function(a){return a.status==='active';}).length;
        var defect = assets.filter(function(a){return a.status==='defect';}).length;
        $('#ialb-stats').html(
            statCard('Räume', rooms.length, '#3b82f6') +
            statCard('Geräte', total, '#10b981') +
            statCard('Aktiv', active, '#059669') +
            statCard('Defekt', defect, '#ef4444')
        );
    }
    function statCard(label, value, color) {
        return '<div class="ialb-stat" style="border-left:4px solid '+color+'"><div class="ialb-stat-value">'+value+'</div><div class="ialb-stat-label">'+label+'</div></div>';
    }

    function renderFloorPlans(plans, rooms) {
        if (!plans.length) return;
        $('#ialb-floorplan-section').show();
        var sel = $('#ialb-fp-select').empty();
        plans.forEach(function(fp){ sel.append('<option value="'+fp.id+'">'+fp.building+' - '+fp.floor+'</option>'); });
        sel.off('change').on('change', function(){ renderViewer(parseInt(this.value), plans, rooms); });
        renderViewer(plans[0].id, plans, rooms);
    }
    function renderViewer(planId, plans, rooms) {
        var plan = plans.find(function(p){return p.id==planId;});
        if (!plan) return;
        var html = '<div class="ialb-fp-wrap"><img src="'+plan.image_url+'" class="ialb-fp-img">';
        rooms.filter(function(r){return r.floor_plan_id==planId && r.pin_x!=null && r.pin_y!=null;}).forEach(function(r){
            html += '<div class="ialb-pin" style="left:'+(r.pin_x*100)+'%;top:'+(r.pin_y*100)+'%" title="'+r.name+' ('+r.asset_count+')"></div>';
        });
        html += '</div>';
        $('#ialb-fp-viewer').html(html);
    }
    function renderRooms(rooms) {
        if (!rooms.length) { $('#ialb-rooms-grid').html('<p>Keine Räume angelegt.</p>'); return; }
        var html = rooms.map(function(r){
            return '<div class="ialb-card-item"><h3>'+r.name+'</h3><p class="ialb-muted">'+(r.building||'')+' '+(r.floor?' - '+r.floor:'')+'</p><p>'+r.asset_count+' Geräte</p></div>';
        }).join('');
        $('#ialb-rooms-grid').html(html);
    }
});
</script>
