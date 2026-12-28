<div class="detail-head__text">
  <div class="detail-head__title-row">
    <h1 class="page-head__title">{{ $person->fullName() }}</h1>
    <span class="pill {{ $person->isStaff() ? 'pill--success' : 'pill--neutral' }}">{{ $person->isStaff() ? 'Can sign in to the Admin Panel' : 'No Admin Panel access' }}</span>
  </div>
  <p class="page-head__meta">{{ $person->email }}</p>
</div>
