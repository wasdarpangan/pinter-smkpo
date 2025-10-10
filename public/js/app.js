// === Dropdown === //

$('.ui.dropdown')
  .dropdown()
;

$.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
    }
});

$(function() {
    $("#my-form").submit(function (e) {
        $("#btn-submit").attr('disabled', true);
        $('#btn-submit').html('<span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span> Loading...');
        return true;
    });
});

$( document ).ready(function(){
    $('.numbers-only').keypress(function(event) {
        console.log(event);
        var charCode = (evt.which) ? evt.which : event.keyCode
        if (charCode > 31 && (charCode < 48 || charCode > 57))

            return false;
        return true;
    });

    //character-only
    $('.character-only').keypress(function(event) {
        var charCode = (event.which) ? event.which : event.keyCode
        if ((charCode >= 65 && charCode <= 90 || charCode > 57 )||(charCode >= 97 && charCode <= 122 || charCode ==8))
            return true;
        return false;
    });
});

function openModal(url) {
    $.ajax({
        url: url,
        type: 'post',
        data: {

        },
        success: function(data) {
            $('#exampleModal').modal({
                backdrop: 'static',
                keyboard: false
            });
            $('#exampleModal').modal('show');
            $('#exampleModal').html(data);
        },
        error:function (exception) {
            Swal.fire({
                title: 'Failed',
                text: 'Error, '+exception.statusText,
                icon: 'error',
            });
        }
    });
}


function toggleFullScreen() {
    if (!document.fullscreenElement &&    // alternative standard method
     !document.mozFullScreenElement && !document.webkitFullscreenElement) {  // current working methods
      if (document.documentElement.requestFullscreen) {
        document.documentElement.requestFullscreen();
      } else if (document.documentElement.mozRequestFullScreen) {
        document.documentElement.mozRequestFullScreen();
      } else if (document.documentElement.webkitRequestFullscreen) {
        document.documentElement.webkitRequestFullscreen(Element.ALLOW_KEYBOARD_INPUT);
      }
    } else {
       if (document.cancelFullScreen) {
          document.cancelFullScreen();
       } else if (document.mozCancelFullScreen) {
          document.mozCancelFullScreen();
       } else if (document.webkitCancelFullScreen) {
         document.webkitCancelFullScreen();
       }
    }
}
