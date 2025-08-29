function jbVote(id) {
    jQuery.post(jb_ajax.ajaxurl, { action: 'jb_vote', id: id }, function(response) {
        if (response.success) {
            document.getElementById('votes-' + id).innerText = response.votes;
        }
    });
}