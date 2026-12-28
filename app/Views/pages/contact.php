<?php include $viewRoot . '/partials/page-banners.php'; ?>




        
        


        
        


        
        


        
        <section class="container">
            <form id="contact-form" class="contact-form" action="https://api.web3forms.com/submit" method="POST">
                <input type="hidden" name="access_key" value="e9e4f16b-9dd7-4356-9534-e4461f55eedc">

                <div class="form-group">
                    <label for="name">Nom / Entreprise <span class="required">*</span></label>
                    <input type="text" id="name" name="name" required>
                </div>

                <div class="form-group">
                    <label for="subject">Objet</label>
                    <input type="text" id="subject" name="subject">
                </div>

                <div class="form-group">
                    <label for="email">Email <span class="required">*</span></label>
                    <input type="email" id="email" name="email" required>
                </div>

                <div class="form-group">
                    <label for="message">Votre message <span class="required">*</span></label>
                    <textarea id="message" name="message" rows="6" required></textarea>
                </div>

                <div id="h-captcha" class="h-captcha" data-captcha="true" data-lang="fr" data-theme="dark"></div>

                <button type="submit" class="btn btn-fill submit-btn">Envoyer le message <i class="fas fa-paper-plane"></i></button>
                <p id="form-message" class="form-message"></p>
            </form>

            <div class="contact-alt">
                <p>Vous pouvez aussi me joindre directement :</p>
                <?php $socialLinksClass = 'social-links-centered'; include $viewRoot . '/partials/social-links.php'; unset($socialLinksClass); ?>
            </div>
        </section>
