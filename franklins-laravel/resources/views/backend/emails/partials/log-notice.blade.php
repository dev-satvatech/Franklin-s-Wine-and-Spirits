{{-- While emails don't reach anyone. $settings: MailSettings --}}
@if ($settings->serverIsLost())
  <div class="callout">
    <x-backend.icon name="mail" class="icon" />
    <span><strong>The saved mail server details can’t be read any more.</strong> Enter them again on the <x-backend.link can="storeback.email-settings" :href="route('admin.emails.settings.edit')">Email settings</x-backend.link> tab. Until then the mail server in the .env file is used.</span>
  </div>
@elseif (! $settings->sendsForReal())
  <div class="callout">
    <x-backend.icon name="mail" class="icon" />
    <span><strong>No mail server is set up, so emails reach nobody.</strong> They are only written to a log file on the server. Enter a mail server on the <x-backend.link can="storeback.email-settings" :href="route('admin.emails.settings.edit')">Email settings</x-backend.link> tab.</span>
  </div>
@endif
