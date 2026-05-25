<div class="box @if(!empty($class)) {{$class}} @else box-solid @endif" id="accordion">
 
  <div id="collapseFilter" class="panel-collapse active collapse " aria-expanded="false" style="height:0px;">
    <div class="box-body">
      {{$slot}}
    </div>
  </div>
  <div class="box-header with-border" style="cursor: pointer;text-align:center;">
    <h3 class="box-title">
      <a data-toggle="collapse" id="toggle_text" class="collapsed" data-parent="#accordion" href="#collapseFilter">
        {{$title ?? ''}}
      </a>
    </h3>
  </div>
  
</div>
