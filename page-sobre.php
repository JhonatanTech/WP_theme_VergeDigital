<?php
//Template Name: Sobre
?>
<?php get_header(); ?>

<div class="container sobre">
    <h1>Um estúdio multifuncional com tudo que sua marca precisa para decolar.</h1>
    <p>A Vergê Digital é um estúdio de São Paulo que nasceu em 2025 para unir duas áreas complementares: design e programação. Nossa missão é transformar ideias em soluções visuais e digitais impactantes, fortalecendo marcas e negócios.</p>
    <a href="<?php echo esc_url(vergedigital_whatsapp('Olá, Vergê! Conheci o estúdio pela página Sobre e quero saber mais sobre como vocês trabalham.')); ?>">Fale com a gente pelo WhatsApp <span class="material-icons-round">arrow_outward</span></a>
</div>

<section class="servicos">
    <div class="container">
        <h2 class="servicos__titulo">Nossos serviços</h2>
        <?php /* Cada card é um link para a categoria do serviço no portfólio. */ ?>
        <div class="servicos__grid">

            <a class="servico-box destaque" href="<?php echo esc_url(vergedigital_link_servico('identidade-visual')); ?>">
                <div class="servico-box__icone">
                    <img src="<?php echo get_template_directory_uri(); ?>/img/identidade.webp" width="700" height="467" alt="Identidade visual">
                </div>
                <div class="servico-box__conteudo">
                    <h3>Identidade visual</h3>
                    <p>Acabou de criar sua marca? Comece pela identidade visual. Ela é a cara da sua marca: logo, cores e tudo o que faz seu negócio ser reconhecido de longe.</p>
                </div>
                <div class="servico-box__action">
                    <span class="material-icons-round">arrow_outward</span>
                </div>
            </a>

            <a class="servico-box" href="<?php echo esc_url(vergedigital_link_servico('design-grafico')); ?>">
                <div class="servico-box__icone">
                    <img src="<?php echo get_template_directory_uri(); ?>/img/grafico.webp" width="700" height="467" alt="Design gráfico">
                </div>
                <div class="servico-box__conteudo">
                    <h3>Design gráfico</h3>
                    <p>Já tem uma identidade e precisa de um material profissional? Criamos cartões, apresentações, embalagens e tudo o que sua marca precisa.</p>
                </div>
                <div class="servico-box__action">
                    <span class="material-icons-round">arrow_outward</span>
                </div>
            </a>

            <a class="servico-box" href="<?php echo esc_url(vergedigital_link_servico('editorial')); ?>">
                <div class="servico-box__icone">
                    <img src="<?php echo get_template_directory_uri(); ?>/img/editorial.webp" width="700" height="467" alt="Design editorial">
                </div>
                <div class="servico-box__conteudo">
                    <h3>Design editorial</h3>
                    <p>Seu conteúdo, mais atrativo e profissional. Criamos layouts para livros, revistas, catálogos e materiais informativos, sejam para impressão ou digitais.</p>
                </div>
                <div class="servico-box__action">
                    <span class="material-icons-round">arrow_outward</span>
                </div>
            </a>

            <a class="servico-box" href="<?php echo esc_url(vergedigital_link_servico('sites')); ?>">
                <div class="servico-box__icone">
                    <img src="<?php echo get_template_directory_uri(); ?>/img/webdesign.webp" width="700" height="467" alt="Webdesign & Programação">
                </div>
                <div class="servico-box__conteudo">
                    <h3>Webdesign & Programação</h3>
                    <p>Seu site está pronto para impressionar? Criamos plataformas intuitivas, responsivas e com design estratégico.</p>
                </div>
                <div class="servico-box__mockup">
                    <img src="<?php echo get_template_directory_uri(); ?>/img/mockup-note.png" width="808" height="480" alt="Mac Pro 16">
                </div>
                <div class="servico-box__action">
                    <span class="material-icons-round">arrow_outward</span>
                </div>
            </a>

            <a class="servico-box" href="<?php echo esc_url(vergedigital_link_servico('social-media')); ?>">
                <div class="servico-box__icone">
                    <img src="<?php echo get_template_directory_uri(); ?>/img/socialmedia.webp" width="700" height="467" alt="Social media">
                </div>
                <div class="servico-box__conteudo">
                    <h3>Social media</h3>
                    <p>Suas redes sociais com uma identidade forte, garantindo que o público sempre esteja em contato com você. Posts, templates e artes que engajam e vendem.</p>
                </div>
                <div class="servico-box__action">
                    <span class="material-icons-round">arrow_outward</span>
                </div>
            </a>
        </div>
    </div>
</section>

<hr class="container">

<section class="essencia">
    <div class="container essencia__container">
        <div class="essencia__texto">
            <h2>Nossa <span>essência</span></h2>
            <p>
                Somos um estúdio localizado em São Paulo, que acredita na fusão entre tecnologia e design para criar experiências marcantes.
                Com um olhar inovador e estratégico, buscamos entregar soluções funcionais, criativas e personalizadas para cada projeto.
            </p>
        </div>
        <div class="essencia__imagem">
            <img src="<?php echo get_template_directory_uri(); ?>/img/isotipo-glass.webp" width="800" height="533" alt="Forma abstrata" />
        </div>
    </div>
</section>

<hr class="container">

<section class="equipe">
    <div class="container">
        <h2>Quem faz a Vergê</h2>
        <div class="equipe__grid">
            <div class="equipe__pessoa">
                <h3>Gabrielle Delgado</h3>
                <p class="equipe__funcao">Design gráfico e editorial</p>
                <p>Formada em Arquitetura e Urbanismo pela USP, Gabrielle atua em design editorial, identidade visual, embalagens, social media e web design. Já trabalhou com editoras, gravadoras, autores independentes e agências.</p>
                <a href="https://www.linkedin.com/in/gabriellemsd/" target="_blank" rel="noopener" aria-label="LinkedIn de Gabrielle Delgado">LinkedIn <span class="material-icons-round" aria-hidden="true">arrow_outward</span></a>
            </div>
            <div class="equipe__pessoa">
                <h3>Jhonatan Torres</h3>
                <p class="equipe__funcao">Desenvolvimento front-end</p>
                <p>Atua com desenvolvimento web desde 2020, em sites e lojas virtuais, com experiência em WordPress, Magento e SEO técnico. Formação em Gestão da Tecnologia da Informação pela Fatec e pós-graduação em Tecnologias e Inovações Web.</p>
                <a href="https://www.linkedin.com/in/jhonatanctorres/" target="_blank" rel="noopener" aria-label="LinkedIn de Jhonatan Torres">LinkedIn <span class="material-icons-round" aria-hidden="true">arrow_outward</span></a>
            </div>
        </div>
    </div>
</section>

<?php get_footer(); ?>