<div class="email-page">

    <div class="email-top-grid">
    <section class="panel email-main-panel">
            <div class="panel-header">
                <div>
                    <h2>Configuration email</h2>
                    <p class="panel-subtitle">Paramètres globaux, provider actif et réglages principaux.</p>
                </div>
            </div>

            <div class="panel-body">

                <div class="form-row">
                    <div class="form-group">
                        <label for="activeProvider">Provider actif</label>
                        <select id="activeProvider" class="select">
                            <option value="brevo">Brevo</option>
                            <option value="mailjet">Mailjet</option>
                            <option value="aws_ses">AWS SES</option>
                            <option value="smtp">SMTP</option>
                            <option value="mailgun">Mailgun</option>
                            <option value="sendpulse">SendPulse</option>
                            <option value="mailrelay">Mailrelay</option>
                            <option value="rapidmail">Rapidmail</option>
                            <option value="benchmarkmail">Benchmark Email</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="replyToEmail">Reply-To email</label>
                        <input type="email" id="replyToEmail" class="input" placeholder="reply@domaine.com">
                    </div>

                    <div class="form-group">
                        <label for="replyToName">Reply-To nom</label>
                        <input type="text" id="replyToName" class="input" placeholder="Service client">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Mode réponse</label>
                        <div class="toggle-group">
                            <label class="toggle-option"><input type="radio" name="replyMode" value="noreply"> No-reply</label>
                            <label class="toggle-option"><input type="radio" name="replyMode" value="reply_to"> Reply-To actif</label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Mode warmup</label>
                        <div class="toggle-group">
                            <label class="toggle-option"><input type="radio" name="warmupMode" value="1"> Oui</label>
                            <label class="toggle-option"><input type="radio" name="warmupMode" value="0"> Non</label>
                        </div>
                    </div>
                </div>

                <div class="panel-inner">
                    <div class="panel-inner-header">
                        <h4>Limites d’envoi</h4>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="maxPerHour">Max emails / heure</label>
                            <input type="number" id="maxPerHour" class="input" min="0" placeholder="100">
                        </div>

                        <div class="form-group">
                            <label for="maxPerDay">Max emails / jour</label>
                            <input type="number" id="maxPerDay" class="input" min="0" placeholder="1000">
                        </div>
                    </div>
                </div>

                <div class="panel-inner">
                    <div class="panel-inner-header">
                        <h4>Provider</h4>
                    </div>

                    <div class="provider-panels">

                        <div class="provider-panel" data-provider-panel="brevo">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="brevoSenderEmail">Sender email</label>
                                    <input type="email" id="brevoSenderEmail" class="input" placeholder="sender@domaine.com">
                                </div>

                                <div class="form-group">
                                    <label for="brevoSenderName">Sender nom</label>
                                    <input type="text" id="brevoSenderName" class="input" placeholder="Cedlemec">
                                </div>

                                <div class="form-group">
                                    <label for="brevoApiKey">API Key</label>
                                    <input type="text" id="brevoApiKey" class="input" placeholder="Brevo API key">
                                </div>
                            </div>
                        </div>

                        <div class="provider-panel hidden" data-provider-panel="mailjet">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="mailjetSenderEmail">Sender email</label>
                                    <input type="email" id="mailjetSenderEmail" class="input" placeholder="sender@domaine.com">
                                </div>

                                <div class="form-group">
                                    <label for="mailjetSenderName">Sender nom</label>
                                    <input type="text" id="mailjetSenderName" class="input" placeholder="Cedlemec">
                                </div>

                                <div class="form-group">
                                    <label for="mailjetApiKey">API Key</label>
                                    <input type="text" id="mailjetApiKey" class="input" placeholder="API key">
                                </div>

                                <div class="form-group">
                                    <label for="mailjetApiSecret">API Secret</label>
                                    <input type="text" id="mailjetApiSecret" class="input" placeholder="API secret">
                                </div>
                            </div>
                        </div>

                        <div class="provider-panel hidden" data-provider-panel="aws_ses">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="awsSesSenderEmail">Sender email</label>
                                    <input type="email" id="awsSesSenderEmail" class="input" placeholder="sender@domaine.com">
                                </div>

                                <div class="form-group">
                                    <label for="awsSesSenderName">Sender nom</label>
                                    <input type="text" id="awsSesSenderName" class="input" placeholder="Cedlemec">
                                </div>

                                <div class="form-group">
                                    <label for="awsSesAccessKey">Access Key</label>
                                    <input type="text" id="awsSesAccessKey" class="input" placeholder="AWS access key">
                                </div>

                                <div class="form-group">
                                    <label for="awsSesSecretKey">Secret Key</label>
                                    <input type="text" id="awsSesSecretKey" class="input" placeholder="AWS secret key">
                                </div>

                                <div class="form-group">
                                    <label for="awsSesRegion">Region</label>
                                    <input type="text" id="awsSesRegion" class="input" placeholder="eu-west-1">
                                </div>
                            </div>
                        </div>

                        <div class="provider-panel hidden" data-provider-panel="smtp">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="smtpSenderEmail">Sender email</label>
                                    <input type="email" id="smtpSenderEmail" class="input" placeholder="sender@domaine.com">
                                </div>

                                <div class="form-group">
                                    <label for="smtpSenderName">Sender nom</label>
                                    <input type="text" id="smtpSenderName" class="input" placeholder="Cedlemec">
                                </div>

                                <div class="form-group">
                                    <label for="smtpHost">Host</label>
                                    <input type="text" id="smtpHost" class="input" placeholder="smtp.domaine.com">
                                </div>

                                <div class="form-group">
                                    <label for="smtpPort">Port</label>
                                    <input type="number" id="smtpPort" class="input" placeholder="587">
                                </div>

                                <div class="form-group">
                                    <label for="smtpUsername">Username</label>
                                    <input type="text" id="smtpUsername" class="input" placeholder="Username SMTP">
                                </div>

                                <div class="form-group">
                                    <label for="smtpPassword">Password</label>
                                    <input type="password" id="smtpPassword" class="input" placeholder="Password SMTP">
                                </div>

                                <div class="form-group">
                                    <label for="smtpEncryption">Encryption</label>
                                    <select id="smtpEncryption" class="select">
                                        <option value="tls">TLS</option>
                                        <option value="ssl">SSL</option>
                                        <option value="">Aucune</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="provider-panel hidden" data-provider-panel="mailgun">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="mailgunSenderEmail">Sender email</label>
                                    <input type="email" id="mailgunSenderEmail" class="input" placeholder="sender@domaine.com">
                                </div>

                                <div class="form-group">
                                    <label for="mailgunSenderName">Sender nom</label>
                                    <input type="text" id="mailgunSenderName" class="input" placeholder="Cedlemec">
                                </div>

                                <div class="form-group">
                                    <label for="mailgunApiKey">API Key</label>
                                    <input type="text" id="mailgunApiKey" class="input" placeholder="key-...">
                                </div>

                                <div class="form-group">
                                    <label for="mailgunDomain">Domain</label>
                                    <input type="text" id="mailgunDomain" class="input" placeholder="mg.domaine.com">
                                </div>

                                <div class="form-group">
                                    <label for="mailgunRegion">Region / API host</label>
                                    <input type="text" id="mailgunRegion" class="input" placeholder="api.eu.mailgun.net">
                                </div>
                            </div>
                        </div>

                        <div class="provider-panel hidden" data-provider-panel="sendpulse">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="sendpulseSenderEmail">Sender email</label>
                                    <input type="email" id="sendpulseSenderEmail" class="input" placeholder="sender@domaine.com">
                                </div>

                                <div class="form-group">
                                    <label for="sendpulseSenderName">Sender nom</label>
                                    <input type="text" id="sendpulseSenderName" class="input" placeholder="Cedlemec">
                                </div>

                                <div class="form-group">
                                    <label for="sendpulseUserId">User ID</label>
                                    <input type="text" id="sendpulseUserId" class="input" placeholder="User ID">
                                </div>

                                <div class="form-group">
                                    <label for="sendpulseSecret">Secret</label>
                                    <input type="text" id="sendpulseSecret" class="input" placeholder="Secret">
                                </div>
                            </div>
                        </div>

                        <div class="provider-panel hidden" data-provider-panel="mailrelay">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="mailrelaySenderEmail">Sender email</label>
                                    <input type="email" id="mailrelaySenderEmail" class="input" placeholder="sender@domaine.com">
                                </div>

                                <div class="form-group">
                                    <label for="mailrelaySenderName">Sender nom</label>
                                    <input type="text" id="mailrelaySenderName" class="input" placeholder="Cedlemec">
                                </div>

                                <div class="form-group">
                                    <label for="mailrelayApiKey">API Key</label>
                                    <input type="text" id="mailrelayApiKey" class="input" placeholder="API Key">
                                </div>

                                <div class="form-group">
                                    <label for="mailrelayApiUrl">API URL</label>
                                    <input type="url" id="mailrelayApiUrl" class="input" placeholder="https://...">
                                </div>
                            </div>
                        </div>

                        <div class="provider-panel hidden" data-provider-panel="rapidmail">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="rapidmailSenderEmail">Sender email</label>
                                    <input type="email" id="rapidmailSenderEmail" class="input" placeholder="sender@domaine.com">
                                </div>

                                <div class="form-group">
                                    <label for="rapidmailSenderName">Sender nom</label>
                                    <input type="text" id="rapidmailSenderName" class="input" placeholder="Cedlemec">
                                </div>

                                <div class="form-group">
                                    <label for="rapidmailUsername">Username</label>
                                    <input type="text" id="rapidmailUsername" class="input" placeholder="Username">
                                </div>

                                <div class="form-group">
                                    <label for="rapidmailPassword">Password</label>
                                    <input type="password" id="rapidmailPassword" class="input" placeholder="Password">
                                </div>
                            </div>
                        </div>

                        <div class="provider-panel hidden" data-provider-panel="benchmarkmail">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="benchmarkSenderEmail">Sender email</label>
                                    <input type="email" id="benchmarkSenderEmail" class="input" placeholder="sender@domaine.com">
                                </div>

                                <div class="form-group">
                                    <label for="benchmarkSenderName">Sender nom</label>
                                    <input type="text" id="benchmarkSenderName" class="input" placeholder="Cedlemec">
                                </div>

                                <div class="form-group">
                                    <label for="benchmarkApiKey">API Key</label>
                                    <input type="text" id="benchmarkApiKey" class="input" placeholder="API Key">
                                </div>

                                <div class="form-group">
                                    <label for="benchmarkApiUrl">API URL</label>
                                    <input type="url" id="benchmarkApiUrl" class="input" placeholder="https://...">
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <div class="form-actions">
                    <button id="saveEmailConfigBtn" class="btn btn-primary">
                        Enregistrer les modifications
                    </button>
                </div>
            </div>
        </section>

        <section class="panel email-test-panel">
            <div class="panel-header">
                <div>
                    <h3>Envoi email test</h3>
                    <p class="panel-subtitle">La configuration enregistrée est utilisée immédiatement pour les emails de test et les publications.</p>
                </div>
            </div>

            <div class="panel-body">
                <div class="form-group">
                    <label for="testRecipientEmail">Email destinataire</label>
                    <input type="email" id="testRecipientEmail" class="input" placeholder="destinataire@exemple.com">
                </div>

                <button id="sendTestEmailBtn" class="btn btn-warning btn-full">
                    Envoyer un email de test
                </button>
            </div>
        </section>

    </div>

    <section class="panel">
        <div class="panel-header">
            <div>
                <h3>Réglages avancés</h3>
                <p class="panel-subtitle">Batchs, retry, cron, API timeout, logs, session et debug.</p>
            </div>
        </div>

        <div class="panel-body">

            <div class="form-row">
                <div class="form-group">
                    <label for="batchSize">Batch size</label>
                    <input type="number" id="batchSize" class="input" min="1" placeholder="50">
                </div>

                <div class="form-group">
                    <label for="batchDelay">Délai entre batches (sec)</label>
                    <input type="number" id="batchDelay" class="input" min="0" step="0.1" placeholder="1">
                </div>

                <div class="form-group">
                    <label for="maxRetries">Max retries</label>
                    <input type="number" id="maxRetries" class="input" min="0" placeholder="5">
                </div>

                <div class="form-group">
                    <label for="retryDelay">Retry delay (sec)</label>
                    <input type="number" id="retryDelay" class="input" min="0" placeholder="300">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="retryStrategy">Retry strategy</label>
                    <select id="retryStrategy" class="select">
                        <option value="fixed">Fixed</option>
                        <option value="exponential">Exponential</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="providerPriority">Provider priority</label>
                    <input type="text" id="providerPriority" class="input" placeholder="mailrelay,brevo,mailjet,mailgun,smtp">
                </div>

                <div class="form-group">
                    <label for="cooldownAfter429">Cooldown provider après erreur (sec)</label>
                    <input type="number" id="cooldownAfter429" class="input" min="0" placeholder="1800">
                </div>

                <div class="form-group">
                    <label for="concurrentWorkers">Concurrent workers</label>
                    <input type="number" id="concurrentWorkers" class="input" min="1" placeholder="1">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="apiTimeout">API timeout (sec)</label>
                    <input type="number" id="apiTimeout" class="input" min="1" placeholder="30">
                </div>

                <div class="form-group">
                    <label for="sessionLifetime">Session lifetime (sec)</label>
                    <input type="number" id="sessionLifetime" class="input" min="300" placeholder="3600">
                </div>

                <div class="form-group">
                    <label for="logRetention">Log retention (jours)</label>
                    <input type="number" id="logRetention" class="input" min="1" placeholder="90">
                </div>

                <div class="form-group">
                    <label>Debug mode</label>
                    <div class="toggle-group">
                        <label class="toggle-option"><input type="radio" name="debugMode" value="1"> Oui</label>
                        <label class="toggle-option"><input type="radio" name="debugMode" value="0"> Non</label>
                    </div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Cron auto trigger publication</label>
                    <div class="toggle-group">
                        <label class="toggle-option"><input type="radio" name="cronAutoTrigger" value="1"> Oui</label>
                        <label class="toggle-option"><input type="radio" name="cronAutoTrigger" value="0"> Non</label>
                    </div>
                </div>

                <div class="form-group">
                    <label>Cron trigger au dashboard</label>
                    <div class="toggle-group">
                        <label class="toggle-option"><input type="radio" name="dashboardCronTrigger" value="1"> Oui</label>
                        <label class="toggle-option"><input type="radio" name="dashboardCronTrigger" value="0"> Non</label>
                    </div>
                </div>

                <div class="form-group">
                    <label for="cronToken">Token cron</label>
                    <input type="text" id="cronToken" class="input" placeholder="Token automatique ou manuel">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="cronTokenExpiration">Expiration token</label>
                    <input type="text" id="cronTokenExpiration" class="input" placeholder="AAAA-MM-JJ HH:MM:SS">
                </div>

                <div class="form-group">
                    <label>&nbsp;</label>
                    <button id="generateCronTokenBtn" class="btn btn-secondary btn-full">
                        Générer un token
                    </button>
                </div>
            </div>

        </div>
    </section>

</div>