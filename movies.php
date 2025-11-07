<?php
include "includes/header.php";

$FinalCategoriesArray = array();
$GetCateGories = webtvpanel_CallApiRequest($hostURL . $bar . "player_api.php?username=" . $username . "&password=" . $password . "&action=get_vod_categories");
if (!empty($GetCateGories)) {
    $FinalCategoriesArray = $GetCateGories;
}
$FinalCategoriesArray["result"] = "success";
$FinalCategoriesArray["data"][0] = (object) array("category_id" => "all", "category_name" => "All", "parent_id" => "0");

include "includes/sideNav.php";
?>

<p class="SerchResult hideOnLoad">
  Search Result of <span id="searchOf">American</span>
  <span class="clearSearch">Clear Search</span>
</p>
<h1 id="NoResultFound" class="hideOnLoad">No Result Found!!</h1>

<div id="posts">
  <center id="fullLoader"><img src="images/roundloader.gif" alt="tv image">
    <p class="text-center">LOADING DATA</p>
  </center>
  <ul class="free-wall grid effect-3 videoSection hideOnLoad" id="MoviesContainer"></ul>
</div>
</div>
<!--- Body Content End--->

<!-- MODAL CODE -->
<div class="modal fade movie-popup" id="menuModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-custom">
    <div class="modal-content">
      <div class="modal-header" style="border:0;"> <span class="p-close" data-dismiss="modal" aria-hidden="true">x</span> </div>
      <div class="modal-body">
        <div class="popup-content">
          <div class="col-sm-5 col-lg-3 col-md-4 col-xs-7">
            <div class="poster">
              <div class="poster-img"><img src="img/poster.jpg" alt="" class="img-responsive"></div>
              <div class="ratting-bar row">
                <p class="pull-left">Overall rate:</p>
                <div class="stars pull-right"> <span class="fa fa-star"></span> <span class="fa fa-star"></span> <span class="fa fa-star"></span> <span class="fa fa-star"></span> <span class="fa fa-star-o"></span> </div>
              </div>
            </div>
          </div>
          <div class="col-sm-7 col-lg-9 col-md-8 col-xs-12">
            <div class="poster-details">
              <h2>SAN ANDREAS</h2>
              <ul>
                <li class="i-year">2016</li>
                <li class="i-duration">114 min</li>
                <li class="i-movie">Action</li>
                <li class="i-trailer"><a href="#">Watch trailer</a></li>
              </ul>
              <p>In the aftermath of a massive earthquake in California, a rescue-chopper pilot <br>
                makes a dangerous journey across the state in order to rescue his estranged <br>
                daughter.</p>
              <div class="fav row">
                <div class="res-list">
                  <select>
                    <option>480p</option>
                    <option selected>720p</option>
                    <option>1080p</option>
                  </select>
                </div>
                <button class="gd">3D</button>
                <button class="add-fav"></button>
              </div>
              <div class="watch-now row">
                <button class="rippler rippler-default">watch it now</button>
              </div>
            </div>
          </div>

          <!-- Caso o HTML de info do filme não traga um holder, criaremos dinamicamente -->
          <div id="player-holder" class="hideOnLoad"></div>

        </div>
      </div>
    </div>
  </div>
</div>

<!-- ====== HLS.js para suporte universal de vídeos ====== -->
<script src="https://cdn.jsdelivr.net/npm/hls.js@latest"></script>

<!-- Variáveis PHP expostas no JS -->
<script>
  const XC_BASE      = "<?= $XCStreamHostUrl . $bar ?>";
  const MOVIE_PREFIX = "<?= $XCStreamHostUrl . $bar . 'movie/' . $username . '/' . $password . '/' ?>";
</script>

<script>
// -------------------- Player com HLS.js (Suporte Universal) --------------------
var hlsPlayer = null;
var currentVideo = null;

function ensurePlayerHolder() {
  if (!document.getElementById('player-holder')) {
    var container = document.querySelector('#menuModal .popup-content') || document.body;
    var holder = document.createElement('div');
    holder.id = 'player-holder';
    container.prepend(holder);
  }
}

function playWithHLS(url) {
  ensurePlayerHolder();
  $('#player-holder').removeClass('hideOnLoad');
  
  // Limpa player anterior
  if (hlsPlayer) {
    hlsPlayer.destroy();
    hlsPlayer = null;
  }
  
  // Cria elemento de vídeo
  $('#player-holder').html(
    '<video id="hls-video" controls autoplay style="width:100%; max-height:500px; background:#000;"></video>'
  );
  
  var video = document.getElementById('hls-video');
  currentVideo = video;
  
  // Verifica se é HLS (.m3u8) ou outro formato
  if (url.toLowerCase().indexOf('.m3u8') > -1) {
    // Usa HLS.js para streams HLS
    if (Hls.isSupported()) {
      hlsPlayer = new Hls({
        enableWorker: true,
        lowLatencyMode: true,
        backBufferLength: 90
      });
      
      hlsPlayer.loadSource(url);
      hlsPlayer.attachMedia(video);
      
      hlsPlayer.on(Hls.Events.MANIFEST_PARSED, function() {
        video.play().catch(function(e) {
          console.log('Autoplay prevented:', e);
        });
      });
      
      hlsPlayer.on(Hls.Events.ERROR, function(event, data) {
        console.error('HLS Error:', data);
        if (data.fatal) {
          switch(data.type) {
            case Hls.ErrorTypes.NETWORK_ERROR:
              console.log('Network error, trying to recover...');
              hlsPlayer.startLoad();
              break;
            case Hls.ErrorTypes.MEDIA_ERROR:
              console.log('Media error, trying to recover...');
              hlsPlayer.recoverMediaError();
              break;
            default:
              console.log('Fatal error, cannot recover');
              alert('Erro ao carregar o vídeo. Verifique sua conexão.');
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

// Compatível com o clique nos cards
function getVideoLinkAjax(StreamId, StreamType) {
  var movieUrl = MOVIE_PREFIX + StreamId;
  playWithHLS(movieUrl);
}

// Usada quando o modal de detalhes chama a reprodução direta
function watchMovie(movie) {
  $('#player-holder').removeClass('hideOnLoad');
  $('.poster-details').addClass('hideOnLoad');
  $('.backToInfo').removeClass('hideOnLoad');

  var movieUrl = MOVIE_PREFIX + movie;
  playWithHLS(movieUrl);
}

// -------------------- Interações de página --------------------
$(document).ready(function () {
  if ($(document).find('.onloadCallCategory').length != 0) {
    var omLoadCategoryID = $(document).find('.onloadCallCategory').data('categoryid');
    var parentControlData = $(document).find('.onloadCallCategory').data('pcon');

    getData(omLoadCategoryID); // sempre carrega

    $(document).find(".rippler").rippler({
      effectClass: 'rippler-effect',
      effectSize: 0,
      addElement: 'div',
      duration: 400
    });
  }

  $(document).on("click", ".Playclick", function () {
    var StreamId = $(this).find('.streamId').val();
    var StreamType = $(this).find('.streamId').data('streamtype');
    $('.Playclick').removeClass('playingChanel');
    $(this).addClass('playingChanel');
    getVideoLinkAjax(StreamId, StreamType);
  });

  $('#SearchData').keypress(function (e) {
    if (e.which == 13) { callSearchFun(); }
  });

  $(document).on("click", "#SearchBtn", function () { callSearchFun(); });
  $(document).on("click", ".clearSearch", function () { removeSearchSec(); });

  $(document).on("click", ".LoadMoreBtn", function () {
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
        action: 'getMoviesDataFromCategoryId',
        categoryID: categoryid,
        dataoffset: dataoffset,
        datalimit: datalimit,
        hostURL: XC_BASE
      },
      success: function (response2) {
        $('.LoadingMoreFa').addClass('hideOnload');
        $('.LoadMoreBtn').remove();
        var MoviesContainer = $('#MoviesContainer');
        MoviesContainer.append(response2);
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

// -------------------- Busca / Layout --------------------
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
    moive_namesearch.each(function (index) {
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
    swal('Enter keyword for search.', { button: false });
    setTimeout(function () { swal.close(); }, 2000);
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

function confirmparent($categoryID = '', $dataoffset = '0', $datalimit = '28') {
  getData($categoryID);
}

function getData($categoryID = '', $dataoffset = '0', $datalimit = '28') {
  $("#NoResultFound").addClass("hideOnLoad");
  removeSearchSec();
  $(this).addClass('active');
  var MoviesContainer = $('#MoviesContainer');
  $('#fullLoader').removeClass('hideOnLoad');
  MoviesContainer.html('').addClass('hideOnLoad');

  $.ajax({
    type: "POST",
    url: "includes/ajax-control.php",
    dataType: "text",
    data: {
      action: 'getMoviesDataFromCategoryId',
      categoryID: $categoryID,
      dataoffset: $dataoffset,
      datalimit: $datalimit,
      hostURL: XC_BASE
    },
    success: function (response2) {
      $('#fullLoader').addClass('hideOnLoad');
      if (response2 != "0") {
        MoviesContainer.html(response2).removeClass('hideOnLoad');
        setformatOfListsByClass('.thumb-b');
        $(document).find(".rippler").rippler({
          effectClass: 'rippler-effect',
          effectSize: 0,
          addElement: 'div',
          duration: 400
        });
      } else {
        $("#NoResultFound").removeClass("hideOnLoad");
      }
    }
  });
}

function setformatOfListsByClass(ClassName = "") {
  $(".free-wall").each(function () {
    var wall = new Freewall(this);
    wall.reset({
      selector: ClassName,
      animate: true,
      cellW: 185,
      cellH: 278,
      fixSize: 0,
      gutterY: 0,
      gutterX: -15,
      onResize: function () { wall.fitWidth(); }
    })
    wall.fitWidth();
    $(this).find('.iconImage').css('width', $(this).find('.iconImage').parent().parent().attr('data-width') + "px");
    $(this).find('.iconImage').css('height', $(this).find('.iconImage').parent().parent().attr('data-height') + "px");
  });
  $(window).trigger("resize");
}

function showInfo($streamID = '') {
  var fullDataVal = $("#fullData-" + $streamID).val();
  $('.sectionNo' + $streamID + '').addClass('InfoLoading');

  $.ajax({
    type: "POST",
    url: "includes/ajax-control.php",
    dataType: "text",
    data: {
      action: 'getMovieInfo',
      movieID: $streamID,
      fullDataVal: fullDataVal,
      hostURL: XC_BASE
    },
    success: function (response2) {
      $('.sectionNo' + $streamID + '').removeClass('InfoLoading');
      $(document).find('.modal-dialog-custom').html(response2);
      $('#menuModal').modal('show');
      $(document).find(".rippler").rippler({
        effectClass: 'rippler-effect',
        effectSize: 0,
        addElement: 'div',
        duration: 400
      });
    }
  })
}
</script>

<?php include "includes/footer.php"; ?>
