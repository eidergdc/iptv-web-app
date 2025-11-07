<?php
include "includes/header.php";

$ShoAllCategories = array();
$FinalCategoriesArray = array();

$GetCateGories = webtvpanel_CallApiRequest(
  $hostURL . $bar . "player_api.php?username=" . $username . "&password=" . $password . "&action=get_series_categories"
);

if ($GetCateGories["result"] == "success") {
    $FinalCategoriesArray = $GetCateGories;
    $FinalCategoriesArray["data"][0] = (object) array("category_id" => "all", "category_name" => "All", "parent_id" => "0");
    $Onlydata = $FinalCategoriesArray["data"];
    $lastvalue = end($Onlydata);
    $lastkey = key($Onlydata);
    $newchangedDataArray = array($lastkey => $lastvalue);
    array_pop($Onlydata);
    $newchangedDataArray = array_merge($newchangedDataArray, $Onlydata);
    $FinalCategoriesArray["data"] = $newchangedDataArray;
} else {
    $FetchAllSeries = webtvpanel_CallApiRequest(
      $hostURL . $bar . "player_api.php?username=" . $username . "&password=" . $password . "&action=get_series"
    );
    if ($FetchAllSeries["result"] == "success") {
        $ShoAllCategories = $FetchAllSeries["data"];
        $FinalCategoriesArray["result"] = "success";
        $FinalCategoriesArray["data"][0] = (object) array("category_id" => "all", "category_name" => "All", "parent_id" => "0");
    }
}

include "includes/sideNav.php";
?>

<p class="SerchResult hideOnLoad">
  Search Result of <span id="searchOf">American</span>
  <span class="clearSearch">Clear Search</span>
</p>
<h1 id="NoResultFound" class="hideOnLoad">No Result Found!!</h1>

<?php if (!empty($ShoAllCategories)) : ?>
  <div id="posts">
    <center id="fullLoader"><img src="images/roundloader.gif" alt="tv image"><p class="text-center">LOADING DATA</p></center>
    <ul class="free-wall grid effect-3 videoSection hideOnLoad" id="SeriesContainer" style="margin-bottom: 50px !important;"></ul>
  </div>
<?php else : ?>
  <div id="posts">
    <center id="fullLoader"><img src="images/roundloader.gif" alt="tv image"><p class="text-center">LOADING DATA</p></center>
    <ul class="free-wall grid effect-3 videoSection hideOnLoad" id="SeriesContainer" style="margin-bottom: 50px !important;"></ul>
  </div>
<?php endif; ?>

</div>

<!-- Modal -->
<div class="modal fade movie-popup" id="menuModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-custom">
    <div class="modal-content">
      <div class="modal-header" style="border:0;"> <span class="p-close" data-dismiss="modal" aria-hidden="true">x</span> </div>
      <div class="modal-body">
        <div class="popup-content t-s">
          <div class="pull-left" style="width: 10%;">
            <div class="poster">
              <div class="poster-img"><img src="img/t-s.jpg" alt="" class="img-responsive"></div>
            </div>
          </div>
          <div class="col-sm-9 col-md-10 col-xs-12">
            <div class="poster-details">
              <h2>Vikings</h2>
              <ul>
                <li><i class="fa fa-anchor"></i>Drama</li>
                <li><i class="fa fa-clock-o"></i>44 min</li>
                <li><i class="fa fa-calendar"></i>2013-2016</li>
                <li> <span class="fa fa-star"></span> <span class="fa fa-star"></span> <span class="fa fa-star"></span> <span class="fa fa-star"></span> <span class="fa fa-star-o"></span></li>
              </ul>
              <p>Vikings follows the adventures of Ragnar Lothbrok...</p>
            </div>
          </div>
          <div class="clearfix"></div>

          <!-- seasons/episodes de exemplo (mantidos) -->
          <div class="ts-content">
            <div class="column seasons">
              <ul>
                <li class="active"><a data-toggle="tab" href="#s-1">Season 1</a></li>
                <li><a data-toggle="tab" href="#s-2">Season 2</a></li>
                <li><a data-toggle="tab" href="#s-3">Season 3</a></li>
                <li><a data-toggle="tab" href="#s-4">Season 4</a></li>
                <li><a data-toggle="tab" href="#s-5">Season 5</a></li>
              </ul>
            </div>

            <div class="column episodes">
              <div class="tab-content">
                <ul id="s-1" class="tab-pane fade in active">
                  <li class="active"><a data-toggle="tab" href="#epis-1"><b>1 </b>Rites of Passage</a></li>
                  <li><a data-toggle="tab" href="#epis-2"><b>2 </b>Wrath of the Northmen </a></li>
                  <li><a data-toggle="tab" href="#epis-3"><b>3 </b>Dispossessed </a></li>
                  <!-- ... -->
                </ul>
                <!-- ... outras seasons omitidas como no original ... -->
              </div>
            </div>

            <div class="column w-content">
              <div class="tab-content">
                <div id="epis-1" class="tab-pane fade in active">
                  <h2>Rites of Passage</h2>
                  <h5>Episode 1</h5>
                  <p>Ragnar goes on a trip of initiation...</p>
                  <div class="fav row">
                    <div class="res-list">
                      <select>
                        <option>480p</option>
                        <option selected>720p</option>
                        <option>1080p</option>
                      </select>
                    </div>
                  </div>
                  <div class="watch-now row"><button>watch it now</button></div>
                </div>
                <!-- demais episódios de exemplo... -->
              </div>
            </div>
          </div>

          <!-- holder do player (criado/mostrado quando necessário) -->
          <div id="player-holder" class="hideOnLoad"></div>

        </div>
      </div>
    </div>
  </div>
</div>

<!-- ====== HLS.js para suporte universal de vídeos ====== -->
<script src="https://cdn.jsdelivr.net/npm/hls.js@latest"></script>

<!-- Expor variáveis PHP para JS -->
<script>
  const XC_BASE        = "<?= $XCStreamHostUrl . $bar ?>";
  const SERIES_PREFIX  = "<?= $XCStreamHostUrl . $bar . 'series/' . $username . '/' . $password . '/' ?>";
</script>

<script>
/* =========================
   Player com HLS.js (Suporte Universal)
   ========================= */
var hlsSeriesPlayer = null;
var currentSeriesVideo = null;

function ensurePlayerHolder() {
  if (!document.getElementById('player-holder')) {
    var container = document.querySelector('#menuModal .popup-content') || document.body;
    var holder = document.createElement('div');
    holder.id = 'player-holder';
    container.appendChild(holder);
  }
}

function playSeriesWithHLS(url) {
  ensurePlayerHolder();
  $('#player-holder').removeClass('hideOnLoad');
  
  // Limpa player anterior
  if (hlsSeriesPlayer) {
    hlsSeriesPlayer.destroy();
    hlsSeriesPlayer = null;
  }
  
  // Cria elemento de vídeo
  $('#player-holder').html(
    '<video id="hls-series-video" controls autoplay style="width:100%; max-height:500px; background:#000;"></video>'
  );
  
  var video = document.getElementById('hls-series-video');
  currentSeriesVideo = video;
  
  // Verifica se é HLS (.m3u8) ou outro formato
  if (url.toLowerCase().indexOf('.m3u8') > -1) {
    // Usa HLS.js para streams HLS
    if (Hls.isSupported()) {
      hlsSeriesPlayer = new Hls({
        enableWorker: true,
        lowLatencyMode: true,
        backBufferLength: 90
      });
      
      hlsSeriesPlayer.loadSource(url);
      hlsSeriesPlayer.attachMedia(video);
      
      hlsSeriesPlayer.on(Hls.Events.MANIFEST_PARSED, function() {
        video.play().catch(function(e) {
          console.log('Autoplay prevented:', e);
        });
      });
      
      hlsSeriesPlayer.on(Hls.Events.ERROR, function(event, data) {
        console.error('HLS Error:', data);
        if (data.fatal) {
          switch(data.type) {
            case Hls.ErrorTypes.NETWORK_ERROR:
              console.log('Network error, trying to recover...');
              hlsSeriesPlayer.startLoad();
              break;
            case Hls.ErrorTypes.MEDIA_ERROR:
              console.log('Media error, trying to recover...');
              hlsSeriesPlayer.recoverMediaError();
              break;
            default:
              console.log('Fatal error, cannot recover');
              alert('Erro ao carregar o episódio. Verifique sua conexão.');
              break;
          }
        }
      });
    } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
      // Safari nativo suporta HLS
      video.src = url;
      video.addEventListener('loadedmetadata', function() {
        video.play();
      });
    }
  } else {
    // Para MP4, MKV, AVI - tenta reprodução direta
    video.src = url;
    video.addEventListener('loadedmetadata', function() {
      video.play().catch(function(e) {
        console.log('Autoplay prevented:', e);
      });
    });
    
    video.addEventListener('error', function(e) {
      console.error('Video error:', e);
      alert('Formato de vídeo não suportado. O servidor pode estar enviando um formato incompatível com navegadores web.');
    });
  }
}

/* =========================
   Comportamento da página
   ========================= */
$(document).ready(function(){
  var SeriesContainer = $("#SeriesContainer");
  if (SeriesContainer.length) {
    var omLoadCategoryID = $(document).find('.onloadCallCategory').data('categoryid');
    var parentControlData = $(document).find('.onloadCallCategory').data('pcon');

    getData(omLoadCategoryID);

    $(document).find(".rippler").rippler({
      effectClass: 'rippler-effect',
      effectSize: 0,
      addElement: 'div',
      duration: 400
    });
  }

  $('#SearchData').keypress(function (e) {
    if (e.which == 13) { callSearchFun(); }
  });

  $(document).on("click", "#SearchBtn", function(){ callSearchFun(); });
  $(document).on("click", ".clearSearch", function(){ removeSearchSec(); });

  $(document).on("click", ".LoadMoreBtn", function(){
    $('.LoadingMoreFa').removeClass('hideOnload');
    var categoryid = $(this).data('categoryid');
    var dataoffset = $(this).data('dataoffset');
    datalimit = Number(28) + Number(dataoffset);
    dataoffset = Number(dataoffset) + Number(1);

    $.ajax({
      type: "POST",
      url: "includes/ajax-control.php",
      dataType: "text",
      data: {
        action: 'GetSeriesByCateGoryId',
        categoryID: categoryid,
        dataoffset: dataoffset,
        datalimit: datalimit,
        hostURL: XC_BASE
      },
      success: function(response2){
        $('.LoadingMoreFa').addClass('hideOnload');
        $('.LoadMoreBtn').remove();
        var SeriesContainer = $('#SeriesContainer');
        SeriesContainer.append(response2);
        setformatOfListsByClass('.thumb-b');
        $('html, body').animate({
          scrollTop: Number($('.un-' + dataoffset).offset().top) - Number(140)
        }, 1500);
        $(document).find(".rippler").rippler({
          effectClass: 'rippler-effect',
          effectSize: 0,
          addElement: 'div',
          duration: 400
        });
      }
    });
  });
});

/* =========================
   Busca / Grid
   ========================= */
function callSearchFun() {
  $('.LoadMoreBtn').addClass('hideOnLoad');
  var SearchData = $("#SearchData").val();
  $('.visible-sec').removeClass('visible-sec');
  $('.SerchResult').addClass('hideOnLoad');
  $('#NoResultFound').addClass('hideOnLoad');

  if (SearchData != "") {
    $('.streamList').addClass('hideOnLoad');
    var moive_namesearch = $('.serch_key');
    filter = SearchData.toUpperCase();
    CustomIndex = 0;
    moive_namesearch.each(function(index){
      if ($(this).val().toUpperCase().indexOf(filter) > -1) {
        $("." + $(this).data('parentliclass')).removeClass('hideOnLoad').addClass('visible-sec');
        CustomIndex = 1;
      }
    });
    if (CustomIndex == 0) { $('#NoResultFound').removeClass('hideOnLoad'); }
    $('#search').removeClass('open');
    $('#searchOf').text(filter);
    $('.SerchResult').removeClass('hideOnLoad');
    setformatOfListsByClass('.visible-sec');
  } else {
    swal('Enter keyword for search.', {button: false});
    setTimeout(function(){ swal.close(); }, 2000);
  }
}

function removeSearchSec() {
  $('.LoadMoreBtn').removeClass('hideOnLoad');
  $('.SerchResult').addClass('hideOnLoad');
  $('#SearchData').val('');
  $('#NoResultFound').addClass('hideOnLoad');
  $('.streamList').removeClass('hideOnLoad');
  setformatOfListsByClass('.thumb-b');
}

function setformatOfListsByClass(ClassName = "") {
  $(".free-wall").each(function() {
    var wall = new Freewall(this);
    wall.reset({
      selector: ClassName,
      animate: true,
      cellW: 185,
      cellH: 278,
      fixSize: 0,
      gutterY: 0,
      gutterX: -15,
      onResize: function() { wall.fitWidth(); }
    })
    wall.fitWidth();
    $(this).find('.iconImage').css('width', $(this).find('.iconImage').parent().parent().attr('data-width') + "px");
    $(this).find('.iconImage').css('height', $(this).find('.iconImage').parent().parent().attr('data-height') + "px");
  });
  $(window).trigger("resize");
  $('#fullLoader').addClass('hideOnLoad');
}

/* =========================
   Carregar dados / Modal
   ========================= */
function confirmparent($categoryID = '', $dataoffset = '0', $datalimit = '28') {
  getData($categoryID);
}

function getData($categoryID = '', $dataoffset = '0', $datalimit = '28') {
  removeSearchSec();
  $(this).addClass('active');
  var SeriesContainer = $('#SeriesContainer');
  SeriesContainer.html('');
  SeriesContainer.addClass('hideOnLoad');
  $('#fullLoader').removeClass('hideOnLoad');

  $.ajax({
    type: "POST",
    url: "includes/ajax-control.php",
    dataType: "text",
    data: {
      action: 'GetSeriesByCateGoryId',
      categoryID: $categoryID,
      dataoffset: $dataoffset,
      datalimit: $datalimit,
      hostURL: XC_BASE
    },
    success: function(response2){
      if (response2 != '0') {
        SeriesContainer.html(response2);
        SeriesContainer.removeClass('hideOnLoad');
        SeriesContainer.css('margin-bottom','50px !important');
        setformatOfListsByClass('.thumb-b');
      } else {
        $('#fullLoader').addClass('hideOnLoad');
        $("#NoResultFound").removeClass("hideOnLoad");
      }
      $(document).find(".rippler").rippler({
        effectClass: 'rippler-effect',
        effectSize: 0,
        addElement: 'div',
        duration: 400
      });
    }
  });
}

function showInfo($seriesID = '') {
  var fullDataVal = $("#fullData-" + $seriesID).val();
  $('.sectionNo' + $seriesID + '').addClass('InfoLoading');

  $.ajax({
    type: "POST",
    url: "includes/ajax-control.php",
    dataType: "text",
    data: {
      action: 'getSeriesInfo',
      seriesID: $seriesID,
      fullDataVal: fullDataVal,
      hostURL: XC_BASE
    },
    success: function(response2){
      if (response2 != "0") {
        $(document).find('.modal-dialog-custom').html(response2);
        $('.sectionNo' + $seriesID + '').removeClass('InfoLoading');
        $('#menuModal').modal('show');
      } else {
        swal('No Result found!!');
        $('.sectionNo' + $seriesID + '').removeClass('InfoLoading');
      }
      $(document).find(".rippler").rippler({
        effectClass: 'rippler-effect',
        effectSize: 0,
        addElement: 'div',
        duration: 400
      });
    }
  });
}

/* =========================
   Controle de episódios
   ========================= */
$(document).on("click", ".backToInfo", function(){
  var episID = $(this).data('episid');
  $(this).addClass('hideOnLoad');
  $('#player-holder').html('').addClass('hideOnLoad');
  $('#epis-' + episID + '').removeClass('hideOnLoad');
});

$(document).on("click", ".episodes li a", function(){
  var episID = $(this).data('episid');
  $('#player-holder').html('').addClass('hideOnLoad');
  $('#epis-' + episID + '').removeClass('hideOnLoad');
  $('.backToInfo').addClass('hideOnLoad');
});

/* =========================
   Reproduzir episódio
   ========================= */
function watchnow($movie, $format) {
  $('#player-holder').removeClass('hideOnLoad');
  $('#epis-' + $movie + '').addClass('hideOnLoad');
  $('#backToInfo-' + $movie + '').removeClass('hideOnLoad');

  // monta a URL no mesmo padrão do original
  var movieVideoLink = SERIES_PREFIX + $movie + '.' + $format;
  playSeriesWithHLS(movieVideoLink);
}
</script>

<?php
include "includes/footer.php";
?>
