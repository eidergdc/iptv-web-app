<?php
date_default_timezone_set('America/Sao_Paulo');

if (!isset($_POST["dateFullData"])) {
    echo '<!DOCTYPE html>
    <html lang="en">
      <head>
        <link href="https://fonts.googleapis.com/css?family=Open+Sans|Raleway" rel="stylesheet">
        <link href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdn.datatables.net/1.10.16/css/dataTables.bootstrap.min.css" rel="stylesheet">
        <script type="text/javascript" src="js/jquery-1.11.2.min.js"></script>
      </head>
      <body>
        <form method="POST" id="FormSubmit" action="">
          <input type="hidden" name="dateFullData" id="InputFieldId" value="">
        </form>
        <script type="text/javascript">
          var currentTime = new Date();
          var getDate = currentTime.getDate();
          var getMonth = currentTime.getMonth() < 12 ? currentTime.getMonth() + 1 : 1;
          var getFullYear = currentTime.getFullYear();
          var getHours = currentTime.getHours();
          var getMinutes = currentTime.getMinutes();
          var getSeconds = currentTime.getSeconds();
          var dateDatatosent = getDate + "-" + getMonth + "-" + getFullYear + " " + getHours + ":" + getMinutes + ":" + getSeconds;
          $("#InputFieldId").val(dateDatatosent);
          if ($("#InputFieldId").val() !== "") { $("#FormSubmit").submit(); }
        </script>
      </body>
    </html>';
    exit;
}

// ====== PÁGINA PRINCIPAL ======
include "includes/header.php";

// Datas
$CurrentPcDateTime = new DateTime($_POST["dateFullData"]);
$CurrentTime = $CurrentPcDateTime->getTimestamp();
if (!empty($ShiftedTimeEPG) && $ShiftedTimeEPG != "0") {
    $CurrentTime = strtotime($ShiftedTimeEPG . " hours", $CurrentTime);
}

// Categorias
$FinalCategoriesArray = array();
$FinalChannelsArray = array();
$FinalChannelsArrayWithEpg = array();

$GetLiveStreamCateGories = webtvpanel_CallApiRequest($hostURL . $bar . "player_api.php?username=" . $username . "&password=" . $password . "&action=get_live_categories");
if ($GetLiveStreamCateGories) {
    $FinalCategoriesArray = $GetLiveStreamCateGories;
}

include "includes/sideNav.php";

// ====== IMPORTS DO VIDEO.JS ======
echo '<link href="https://vjs.zencdn.net/8.10.0/video-js.css" rel="stylesheet">';
echo '<script src="https://vjs.zencdn.net/8.10.0/video.min.js"></script>';
?>

<!-- Expõe variáveis PHP como constantes JS -->
<script>
  const XC_BASE     = "<?= $XCStreamHostUrl . $bar ?>";
  const LIVE_PREFIX = "<?= $XCStreamHostUrl . $bar . 'live/' . $username . '/' . $password . '/' ?>";
  const CURRENT_TS  = "<?= $CurrentTime ?>";
</script>

<script>
/* =========================
   Player (Video.js) + Reconexão
   ========================= */
var vjsPlayer = null;
var reconnectInt = null;

function mountVideoTag() {
  $('#player-wrapper').html(
    '<video id="vjs-player" class="video-js vjs-default-skin vjs-fluid" controls playsinline preload="auto"></video>'
  );
}

function getVideoLinkAjax($Videolink = "", FailCounter = "") {
  $('.Loadicon').remove();

  if (reconnectInt) { clearInterval(reconnectInt); reconnectInt = null; }
  if (vjsPlayer && typeof vjsPlayer.dispose === 'function') {
    try { vjsPlayer.dispose(); } catch(e) {}
  }

  mountVideoTag();

  vjsPlayer = videojs('vjs-player', {
    sources: [{ src: $Videolink, type: 'application/x-mpegURL' }],
    responsive: true,
    fluid: true,
    autoplay: false,
    html5: { vhs: { withCredentials: false } }
  });

  vjsPlayer.on('play', function () {
    if (reconnectInt) { clearInterval(reconnectInt); reconnectInt = null; }
    $('.PlayerLoader .erroronplayer').remove();
  });

  vjsPlayer.on('error', function () {
    var $wrap = $('#player-wrapper');
    $wrap.find('.erroronplayer').remove();
    $wrap.append('<div class="erroronplayer"><span>Playback error, reconnects in 5s (1/5)</span></div>');
    reconnectLoop($Videolink, "new");
  });
}

function reconnectLoop(Link, FailCounter) {
  if (reconnectInt) { clearInterval(reconnectInt); }
  var counter = (FailCounter === "new") ? 0 : 0;

  reconnectInt = setInterval(function () {
    counter++;

    if (counter < 5) {
      var showText = counter + 1;
      var $wrap = $('#player-wrapper');
      $wrap.find('.erroronplayer').remove();
      $wrap.append('<div class="erroronplayer"><span>Playback error, reconnects in 5s (' + showText + '/5)</span></div>');

      if (vjsPlayer && typeof vjsPlayer.dispose === 'function') {
        try { vjsPlayer.dispose(); } catch (e) {}
      }
      mountVideoTag();

      vjsPlayer = videojs('vjs-player', {
        sources: [{ src: Link, type: 'application/x-mpegURL' }],
        responsive: true,
        fluid: true,
        autoplay: false
      });

      vjsPlayer.one('play', function () {
        counter = 0;
        clearInterval(reconnectInt);
        reconnectInt = null;
        $('#player-wrapper').find('.erroronplayer').remove();
      });

      vjsPlayer.one('error', function () { /* deixa o loop tentar de novo */ });

    } else {
      clearInterval(reconnectInt);
      reconnectInt = null;
      counter = 0;
      var $wrap = $('#player-wrapper');
      $wrap.html('').attr('class', '').css('text-align', 'center')
           .html('<div class="erroronplayer"><span>Sorry, this video can not be played.<br> Please try again or pick another video.</span></div>');
    }
  }, 5000);
}

/* =========================
   Demais funções da página
   ========================= */

function confirmparent(categoryID = '', onload = '') {
  if (onload == 1) {
    $('.main-fullContainer').addClass('hideOnLoad');
    $('#fullLoader').addClass('hideOnLoad');
    $('.chanelLoader').hide();
    $('#fullLoader').addClass('hideOnLoad');
    $('.chanels').html("");
    $('.liveEPG').html('').hide();
    $('#player-wrapper').addClass('noResult').html('');
  }
  $("#confirmpasswordbtn").data('categoryID', categoryID);
  $('#confirmparentPopup').modal('show');
}

function getData($categoryID = '') {
  if (reconnectInt) { clearInterval(reconnectInt); reconnectInt = null; }
  removeSearchSec();
  $('.chanels').html('');
  $('.chanelLoader').show().removeClass('hideOnLoad');

  $.ajax({
    type: "POST",
    url: "includes/ajax-control.php",
    dataType: "text",
    data: {
      action: 'getStreamsFromID',
      categoryID: $categoryID,
      hostURL: XC_BASE
    },
    success: function (response2) {
      $getStreamsfromCategory = response2;
      $('.chanelLoader').hide();
      $('#fullLoader').addClass('hideOnLoad');

      $('.chanels').html($getStreamsfromCategory);
      var StreamId = $('.Playclick').first().find('.streamId').val();
      var StreamType = $('.Playclick').first().find('.streamId').data('streamtype');
      $('.Playclick').first().addClass('playingChanel');

      $(document).find(".rippler").rippler({
        effectClass: 'rippler-effect',
        effectSize: 0,
        addElement: 'div',
        duration: 400
      });

      var $Videolink = LIVE_PREFIX + StreamId + ".m3u8";
      getVideoLinkAjax($Videolink);
      getEPGdata(StreamId);
    }
  });
}

function getEPGdata($streamID = '') {
  $('.liveEPG').html('').hide();
  $('.epgloader').removeClass('hideOnLoad');

  var CurrentTime = $("#CurrentTime").val();
  $.ajax({
    type: "POST",
    url: "includes/epgdata.php",
    dataType: "text",
    data: {
      action: 'GetEpgDataByStreamid',
      StreamId: $streamID,
      CurrentTime: CurrentTime,
      hostURL: XC_BASE
    },
    success: function (response) {
      if (response != "0") {
        $('.liveEPG').show().html(response);
        $('.epgloader').addClass('hideOnLoad');
        if ($(document).find('.NowPlayingActive').length >= 1) {
          var scroll = $(document).find('.NowPlayingActive').offset().top;
          var scrollHolder = $(document).find('.liveEPG').offset().top;
          scroll = scroll - scrollHolder;
          $(document).find('.tab-pane.active').animate({ scrollTop: (scroll - 100) }, 500);
        }
      }
    }
  });
}

$(document).ready(function () {
  $(".showbtn").click(function (e) {
    e.preventDefault();
    var currenteye = $(this).data('currenteye');
    var InputID = $(this).attr('href')
    var faid = $(this).data('faid');
    if (currenteye == "hide") {
      $(this).data('currenteye', 'show');
      $(InputID).attr('type', 'password');
      $("#" + faid).removeClass("fa fa-eye").addClass("fa fa-eye-slash");
    } else {
      $(this).data('currenteye', 'hide')
      $(InputID).attr('type', 'text');
      $("#" + faid).removeClass("fa fa-eye-slash").addClass("fa fa-eye");
    }
  });

  $('#confirmpasswordbtn').click(function () {
    $("#parentPass").removeClass('addredborder');
    var parentPass = $("#parentPass").val();
    var categoryid = $(this).data('categoryID');
    if (parentPass == "") {
      $("#parentPass").addClass('addredborder');
    } else {
      $('#checkingprocess2').removeClass('hideOnLoad');
      $.ajax({
        type: "POST",
        url: "includes/ajax-control.php",
        dataType: "text",
        data: { action: 'confirm_parentpassword', parentPass: parentPass },
        success: function (response2) {
          $('#checkingprocess2').addClass('hideOnLoad');
          if (response2 != 0) {
            $('#parentPass').val('');
            $('#confirmparentPopup').modal('hide');
            getData(categoryid);
          } else {
            swal({ title: 'Error!', text: 'Invalid PIN !!!', icon: 'warning' });
          }
        }
      });
    }
  });

  $('#SearchData').keypress(function (e) {
    if (e.which == 13) { callSearchFun(); }
  });

  var omLoadCategoryID = $(document).find('.onloadCallCategory').data('categoryid');
  var parentControlData = $(document).find('.onloadCallCategory').data('pcon');
  if (parentControlData == 1) { confirmparent(omLoadCategoryID, 1); }
  else { getData(omLoadCategoryID); }

  $(document).on("click", ".Playclick", function () {
    $('.epgloader').removeClass('hideOnLoad');
    $('liveEPG').html('');
    var StreamId = $(this).find('.streamId').val();
    var StreamType = $(this).find('.streamId').data('streamtype');
    $('.Playclick').removeClass('playingChanel');
    $(this).addClass('playingChanel');

    var $Videolink = LIVE_PREFIX + StreamId + ".m3u8";
    getVideoLinkAjax($Videolink);
    getEPGdata(StreamId);

    var scroll1 = $(document).find('.video-player1').offset().top;
    $('body, html').animate({ scrollTop: (scroll1 - 100) }, 500);
  });

  $(document).on("click", "#SearchBtn", function () { callSearchFun(); });
  $(document).on("click", ".clearSearch", function () { removeSearchSec(); });
});

function callSearchFun() {
  $('#noResultFound').remove();
  var SearchData = $("#SearchData").val();
  if (SearchData != "") {
    $('.streamList').addClass('hideOnLoad');
    var moive_namesearch = $('.serch_key');
    filter = SearchData.toUpperCase();
    CustomIndex = 0;
    moive_namesearch.each(function (index) {
      if ($(this).val().toUpperCase().indexOf(filter) > -1) {
        $("." + $(this).data('parentliclass')).removeClass('hideOnLoad');
        CustomIndex = 1;
      }
    });
    if (CustomIndex == 0) {
      $('.channels-ul').append('<li id="noResultFound">No Result Found!!')
    }
    $('#search').removeClass('open');
    $('.clearSearch').removeClass('hideOnLoad');
  } else {
    swal('Enter keyword for search.', { button: false });
    setTimeout(function () { swal.close(); }, 2000);
  }
}

function removeSearchSec() {
  $('#SearchData').val('');
  $('#noResultFound').remove();
  $('.clearSearch').addClass('hideOnLoad');
  $('.streamList').removeClass('hideOnLoad');
}
</script>

<style type="text/css">
  .PlayerLoader .erroronplayer { position: relative; top: 150px; }
  .addredborder { border:1px solid red !important; }
  .modal-backdrop { z-index: 1040 !important; }
  .modal-dialog { z-index: 1100 !important; }
  .in { background: rgba(0, 0, 0, 0.95); }
  button#UpdateParentPassword { position: relative; top: 18px; }
  .commoncs2, .commoncs2:focus, .commoncs2:active {
    background: transparent; color: #000 !important; padding: 0;
    box-shadow: none; outline: none; border: 0; border-bottom: 1px solid #000; border-radius: 0;
  }
  .commoncs2::-webkit-input-placeholder { color: #000 !important; }
  a.showbtn { top: -22px; position: relative; left: 94%; }
  a.popsbtn { top: -32px; }
</style>

<!-- Modal PIN -->
<div class="modal fade" id="confirmparentPopup" role="dialog" data-backdrop="static" data-keyboard="false">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">Confirm PIN</h4>
      </div>
      <div class="modal-body">
        <input type="password" id="parentPass" class="form-control commoncs2" placeholder="Enter PIN" value="">
        <a href="#parentPass" data-currenteye="show" data-faid="fappass" class="showbtn popsbtn"><i class="fa fa-eye-slash" id="fappass" aria-hidden="true"></i></a>
      </div>
      <div class="modal-footer">
        <button type="button" id="confirmpasswordbtn" class="btn btn-primary">Confirm <i class="fa fa-spin fa-spinner hideOnLoad" id="checkingprocess2"></i></button>
        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<div class="container-fluid">
  <center id="fullLoader"><img src="images/roundloader.gif"><p class="text-center">LOADING DATA</p></center>
  <input type="hidden" id="CurrentTime" value="<?= $CurrentTime; ?>" data-temp="<?= date('Y M d h:i A', $CurrentTime); ?>">

  <!-- Live Channels -->
  <div class="col-sm-5">
    <h2 style="margin-top: 30px;">Live Channels <span class="clearSearch hideOnLoad rippler rippler-default">Clear Search</span></h2>
    <div class="channel-list">
      <div class="chanelLoader hideOnLoad">
        <center><img src="images/roundloader.gif"><p class="text-center">LOADING CHANNELS</p></center>
      </div>
      <ul class="free-wall chanels channels-ul"></ul>
    </div>
  </div>

  <!-- Video Player -->
  <div class="col-sm-7">
    <div class="video-player1">
      <div id="player-wrapper" style="text-align: center;">
        <center class="PlayerLoader">
          <div class="Loadicon" role="button" tabindex="0" aria-label="Loading">
            <!-- Ícone apenas visual -->
            <svg xmlns="http://www.w3.org/2000/svg" class="jw-svg-icon jw-svg-icon-buffer" viewBox="0 0 240 240" focusable="false">
              <path id="PloaderIcon" d="M120,186.667a66.667,66.667,0,0,1,0-133.333V40a80,80,0,1,0,80,80H186.667A66.846,66.846,0,0,1,120,186.667Z"></path>
            </svg>
          </div>
        </center>
      </div>
    </div>
  </div>

  <!-- EPG -->
  <div class="col-sm-7">
    <div class="playlist">
      <div class="epgloader hideOnLoad">
        <center><img src="images/roundloader.gif"><p class="text-center">LOADING EPG</p></center>
      </div>
      <div class="liveEPG"></div>
    </div>
  </div>

  <div class="clearfix"></div>

  <!-- Lista oculta (mantida) -->
  <div class="col-sm-5 hide">
    <h2 style="margin-top: 30px;">TV/All/By Numbers</h2>
    <div class="channel-list">
      <ul class="free-wall">
        <li id="video1"><span class="number">1</span><i class="fa fa-television"></i><i class="fa fa-star"></i><i class="fa fa-repeat"></i><label>Mega</label></li>
        <li id="video2"><span class="number">2</span><i class="fa fa-television"></i><i class="fa fa-star"></i><i class="fa fa-repeat"></i><label>A1</label></li>
        <li id="video3"><span class="number">3</span><i class="fa fa-television"></i><i class="fa fa-star"></i><i class="fa fa-repeat"></i><label>Channel 1</label></li>
        <li id="video4"><span class="number">4</span><i class="fa fa-television"></i><i class="fa fa-star"></i><i class="fa fa-repeat"></i><label>Global Channel</label></li>
        <li><span class="number">5</span><i class="fa fa-television"></i><i class="fa fa-star"></i><i class="fa fa-repeat"></i><label>Channel Mega</label></li>
        <li><span class="number">6</span><i class="fa fa-television"></i><i class="fa fa-star"></i><i class="fa fa-repeat"></i><label>Super Stop</label></li>
        <li><span class="number">7</span><i class="fa fa-television"></i><i class="fa fa-star"></i><i class="fa fa-repeat"></i><label>Example Channel</label></li>
        <li><span class="number">8</span><i class="fa fa-television"></i><i class="fa fa-star"></i><i class="fa fa-repeat"></i><label>A1</label></li>
        <li><span class="number">9</span><i class="fa fa-television"></i><i class="fa fa-star"></i><i class="fa fa-repeat"></i><label>Mega Channel</label></li>
        <li><span class="number">10</span><i class="fa fa-television"></i><i class="fa fa-star"></i><i class="fa fa-repeat"></i><label>Custom Channel</label></li>
        <li><span class="number">11</span><i class="fa fa-television"></i><i class="fa fa-star"></i><i class="fa fa-repeat"></i><label>Tune Up</label></li>
        <li><span class="number">12</span><i class="fa fa-television"></i><i class="fa fa-star"></i><i class="fa fa-repeat"></i><label>One Channel</label></li>
      </ul>
    </div>
  </div>
</div>

<?php include "includes/footer.php"; ?>