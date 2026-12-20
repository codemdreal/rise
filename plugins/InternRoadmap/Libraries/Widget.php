<?php
namespace InternRoadmap\Libraries;
class Widget {
    public static function esc($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
    private static function icon($status,$color){
        if($status==='completed')return '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>';
        if($status==='current')return '<svg width="14" height="14" viewBox="0 0 24 24" fill="#ffffff"><polygon points="6 3 20 12 6 21 6 3"></polygon></svg>';
        return '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#98a2b3" stroke-width="2.4" stroke-linecap="round"><circle cx="12" cy="12" r="9"></circle><polyline points="12 7 12 12 15.5 14"></polyline></svg>';
    }
    public static function render($roadmap,$fullUrl=''){
        $e=function($v){return self::esc($v);};
        $uid='irw'.substr(md5(uniqid('',true)),0,8);
        $html='<div class="'.$uid.'" style="background:#ffffff;border:1px solid #eaecf0;border-radius:14px;padding:20px 22px;margin-bottom:20px;font-family:inherit">';
        $html.='<style>.'.$uid.' .ir-tab{border:1px solid #d0d5dd;background:#ffffff;color:#344054;border-radius:999px;padding:6px 14px;font-weight:600;font-size:13px;cursor:pointer}'
            .'.'.$uid.' .ir-tab.ir-on{color:#ffffff;border-color:transparent}'
            .'.'.$uid.' .ir-row{display:flex;gap:14px;position:relative;padding:0 0 18px 0}'
            .'.'.$uid.' .ir-row:before{content:"";position:absolute;left:15px;top:34px;bottom:0;width:2px;background:#eaecf0}'
            .'.'.$uid.' .ir-row:last-child:before{display:none}'
            .'.'.$uid.' .ir-dot{width:32px;height:32px;border-radius:50%;flex:0 0 32px;display:flex;align-items:center;justify-content:center;z-index:1}'
            .'.'.$uid.' .ir-cur{background:#f8f9ff;border:1px solid #d6dcff;border-radius:12px;padding:12px 14px;margin:-6px -6px 12px 38px}'
            .'</style>';
        $html.='<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap">'
            .'<div><h4 style="margin:0;font-weight:700;font-size:17px;color:#101828">Intern Roadmap</h4>'
            .'<p style="margin:3px 0 0;color:#667085;font-size:13px">Department-wise learning roadmap, 15 Dec 2026 – 14 Mar 2027</p></div>';
        if($fullUrl)$html.='<a href="'.$e($fullUrl).'" style="font-weight:600;font-size:13px;color:#0000FE;text-decoration:none">Open full roadmap</a>';
        $html.='</div>';
        if(!$roadmap){
            $html.='<p style="color:#667085;margin:16px 0 0">No roadmap yet. An admin can add departments and topics.</p></div>';
            return $html;
        }
        $html.='<div style="display:flex;gap:8px;flex-wrap:wrap;margin:16px 0 6px">';
        foreach($roadmap as $i=>$dept){
            $html.='<button type="button" class="ir-tab'.($i===0?' ir-on':'').'" data-ir-dept="'.$i.'" data-ir-color="'.$e($dept->color).'"'
                .($i===0?' style="background:'.$e($dept->color).'"':'').'>'.$e($dept->name).'</button>';
        }
        $html.='</div>';
        foreach($roadmap as $i=>$dept){
            $color=$e($dept->color);
            $html.='<div class="ir-panel" data-ir-panel="'.$i.'" style="display:'.($i===0?'block':'none').'">';
            $html.='<div style="display:flex;align-items:center;gap:12px;margin:10px 0 18px">'
                .'<div style="flex:1;height:8px;background:#eaecf0;border-radius:999px;overflow:hidden"><div style="height:8px;width:'.(int)$dept->progress.'%;background:'.$color.'"></div></div>'
                .'<span style="font-size:13px;font-weight:700;color:#344054">'.(int)$dept->completed.'/'.(int)$dept->total.' done</span></div>';
            if(!$dept->topics)$html.='<p style="color:#667085">No topics yet for this department.</p>';
            foreach($dept->topics as $t){
                $st=$t->effective_status;
                $dotBg=$st==='completed'?'#067647':($st==='current'?$color:'#f2f4f7');
                $badge=$st==='completed'
                    ?'<span style="background:#ecfdf3;color:#067647;border-radius:999px;padding:2px 10px;font-size:11px;font-weight:700">COMPLETED</span>'
                    :($st==='current'
                        ?'<span style="background:'.$color.';color:#ffffff;border-radius:999px;padding:2px 10px;font-size:11px;font-weight:700">NOW RUNNING</span>'
                        :'<span style="background:#f2f4f7;color:#667085;border-radius:999px;padding:2px 10px;font-size:11px;font-weight:700">UPCOMING</span>');
                $dates='';
                if($t->start_date)$dates=date('d M Y',strtotime($t->start_date)).($t->end_date?' – '.date('d M Y',strtotime($t->end_date)):'');
                $inner='<div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap"><strong style="color:'.($st==='upcoming'?'#667085':'#101828').';font-size:14px">'.$e($t->title).'</strong>'.$badge.'</div>'
                    .($dates?'<div style="color:#98a2b3;font-size:12px;margin-top:2px">'.$e($dates).'</div>':'')
                    .($t->description?'<div style="color:#475467;font-size:13px;margin-top:4px;line-height:1.5">'.$e($t->description).'</div>':'');
                $html.='<div class="ir-row"><div class="ir-dot" style="background:'.$dotBg.($st==='current'?';box-shadow:0 0 0 5px #e6e9ff':'').'">'.self::icon($st,$color).'</div>'
                    .($st==='current'?'<div class="ir-cur" style="flex:1;margin-left:0">'.$inner.'</div>':'<div style="flex:1;padding-top:4px">'.$inner.'</div>')
                    .'</div>';
            }
            $html.='</div>';
        }
        $html.='<script>(function(){var root=document.querySelector(".'.$uid.'");if(!root)return;'
            .'root.querySelectorAll(".ir-tab").forEach(function(tab){tab.addEventListener("click",function(){'
            .'root.querySelectorAll(".ir-tab").forEach(function(t){t.classList.remove("ir-on");t.style.background="#ffffff";t.style.color="#344054";});'
            .'tab.classList.add("ir-on");tab.style.background=tab.getAttribute("data-ir-color");tab.style.color="#ffffff";'
            .'root.querySelectorAll(".ir-panel").forEach(function(p){p.style.display=p.getAttribute("data-ir-panel")===tab.getAttribute("data-ir-dept")?"block":"none";});'
            .'});});})();</script>';
        $html.='</div>';
        return $html;
    }
}
