<?php

class OwnerRating extends Controller
{
    public function index()
    {
        Auth::requireOwner();

        $ratingModel = $this->model('Rating_model');
        $paginasi = $this->paginate($ratingModel->hitungSemua(), 15);

        $data = $paginasi + [
            'judul'  => 'Rating & Feedback',
            'daftar' => $ratingModel->semua($paginasi['perHalaman'], $paginasi['offset']),
            'rekap'  => $ratingModel->rekapMenu(),
        ];

        $this->view('templates/owner_header', $data);
        $this->view('owner/rating', $data);
        $this->view('templates/owner_footer');
    }
}
