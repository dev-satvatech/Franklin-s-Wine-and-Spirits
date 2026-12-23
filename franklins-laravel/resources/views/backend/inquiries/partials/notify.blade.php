{{-- "Notify admin": a dropdown to tick admins, and a message to them. $admins: everyone who can be asked. --}}
<section class="card" aria-labelledby="notify-title">
  <div>
    <h2 class="card__title" id="notify-title">Ask an admin to act</h2>
    <p class="card__sub">They get a notification with a link to this claim.</p>
  </div>
  @if ($admins->isEmpty())
    <p class="info__muted">There is no other admin to notify.</p>
  @else
    <form method="post" action="{{ $i['routes']['notify'] }}" class="note-form note-form--last" data-ajax="notify">
      @csrf
      <details class="pick" data-pick>
        <summary class="input-select"><span data-pick-label>Select admins</span></summary>
        <div class="pick__list">
          @foreach ($admins as $admin)
            <label class="pick__option"><input type="checkbox" name="admins[]" value="{{ $admin->id }}" data-name="{{ $admin->fullName() }}"><span class="cell-stack"><span>{{ $admin->fullName() }}</span><small>{{ $admin->email }}</small></span></label>
          @endforeach
        </div>
      </details>
      <label for="notify-message" class="sr-only">Message to the admin (optional)</label>
      <textarea id="notify-message" name="message" rows="2" maxlength="500" placeholder="Message (optional)"></textarea>
      <button type="submit" class="btn btn--secondary"><x-backend.icon name="bell" class="icon" style="width:16px;height:16px" />Notify admin</button>
    </form>
  @endif
</section>
