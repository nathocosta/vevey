<?php

declare(strict_types=1);

namespace Vevey\Customers\Enums;

use App\Contracts\Enums\HasDescription;
use App\Contracts\Enums\HasLabel;
use App\Contracts\Enums\HasTone;
use App\Enums\Tone;

/**
 * The 27 Brazilian UFs (26 states and the Federal District), stored as the two letter code. An address state is one
 * of them; AddressNormalizer reads a typed " sp " as SaoPaulo and refuses anything else with InvalidAddress.
 * The color and the description follow the region.
 */
enum BrazilianState: string implements HasDescription, HasLabel, HasTone
{
    case Acre = 'AC';
    case Alagoas = 'AL';
    case Amazonas = 'AM';
    case Amapa = 'AP';
    case Bahia = 'BA';
    case Ceara = 'CE';
    case DistritoFederal = 'DF';
    case EspiritoSanto = 'ES';
    case Goias = 'GO';
    case Maranhao = 'MA';
    case MinasGerais = 'MG';
    case MatoGrossoDoSul = 'MS';
    case MatoGrosso = 'MT';
    case Para = 'PA';
    case Paraiba = 'PB';
    case Pernambuco = 'PE';
    case Piaui = 'PI';
    case Parana = 'PR';
    case RioDeJaneiro = 'RJ';
    case RioGrandeDoNorte = 'RN';
    case Rondonia = 'RO';
    case Roraima = 'RR';
    case RioGrandeDoSul = 'RS';
    case SantaCatarina = 'SC';
    case Sergipe = 'SE';
    case SaoPaulo = 'SP';
    case Tocantins = 'TO';

    public function isAcre(): bool
    {
        return $this === self::Acre;
    }

    public function isAlagoas(): bool
    {
        return $this === self::Alagoas;
    }

    public function isAmazonas(): bool
    {
        return $this === self::Amazonas;
    }

    public function isAmapa(): bool
    {
        return $this === self::Amapa;
    }

    public function isBahia(): bool
    {
        return $this === self::Bahia;
    }

    public function isCeara(): bool
    {
        return $this === self::Ceara;
    }

    public function isDistritoFederal(): bool
    {
        return $this === self::DistritoFederal;
    }

    public function isEspiritoSanto(): bool
    {
        return $this === self::EspiritoSanto;
    }

    public function isGoias(): bool
    {
        return $this === self::Goias;
    }

    public function isMaranhao(): bool
    {
        return $this === self::Maranhao;
    }

    public function isMinasGerais(): bool
    {
        return $this === self::MinasGerais;
    }

    public function isMatoGrossoDoSul(): bool
    {
        return $this === self::MatoGrossoDoSul;
    }

    public function isMatoGrosso(): bool
    {
        return $this === self::MatoGrosso;
    }

    public function isPara(): bool
    {
        return $this === self::Para;
    }

    public function isParaiba(): bool
    {
        return $this === self::Paraiba;
    }

    public function isPernambuco(): bool
    {
        return $this === self::Pernambuco;
    }

    public function isPiaui(): bool
    {
        return $this === self::Piaui;
    }

    public function isParana(): bool
    {
        return $this === self::Parana;
    }

    public function isRioDeJaneiro(): bool
    {
        return $this === self::RioDeJaneiro;
    }

    public function isRioGrandeDoNorte(): bool
    {
        return $this === self::RioGrandeDoNorte;
    }

    public function isRondonia(): bool
    {
        return $this === self::Rondonia;
    }

    public function isRoraima(): bool
    {
        return $this === self::Roraima;
    }

    public function isRioGrandeDoSul(): bool
    {
        return $this === self::RioGrandeDoSul;
    }

    public function isSantaCatarina(): bool
    {
        return $this === self::SantaCatarina;
    }

    public function isSergipe(): bool
    {
        return $this === self::Sergipe;
    }

    public function isSaoPaulo(): bool
    {
        return $this === self::SaoPaulo;
    }

    public function isTocantins(): bool
    {
        return $this === self::Tocantins;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Acre => 'Acre (AC)',
            self::Alagoas => 'Alagoas (AL)',
            self::Amazonas => 'Amazonas (AM)',
            self::Amapa => 'Amapá (AP)',
            self::Bahia => 'Bahia (BA)',
            self::Ceara => 'Ceará (CE)',
            self::DistritoFederal => 'Distrito Federal (DF)',
            self::EspiritoSanto => 'Espírito Santo (ES)',
            self::Goias => 'Goiás (GO)',
            self::Maranhao => 'Maranhão (MA)',
            self::MinasGerais => 'Minas Gerais (MG)',
            self::MatoGrossoDoSul => 'Mato Grosso do Sul (MS)',
            self::MatoGrosso => 'Mato Grosso (MT)',
            self::Para => 'Pará (PA)',
            self::Paraiba => 'Paraíba (PB)',
            self::Pernambuco => 'Pernambuco (PE)',
            self::Piaui => 'Piauí (PI)',
            self::Parana => 'Paraná (PR)',
            self::RioDeJaneiro => 'Rio de Janeiro (RJ)',
            self::RioGrandeDoNorte => 'Rio Grande do Norte (RN)',
            self::Rondonia => 'Rondônia (RO)',
            self::Roraima => 'Roraima (RR)',
            self::RioGrandeDoSul => 'Rio Grande do Sul (RS)',
            self::SantaCatarina => 'Santa Catarina (SC)',
            self::Sergipe => 'Sergipe (SE)',
            self::SaoPaulo => 'São Paulo (SP)',
            self::Tocantins => 'Tocantins (TO)',
        };
    }

    public function getTone(): Tone
    {
        return match ($this) {
            self::Acre => Tone::Success,
            self::Alagoas => Tone::Warning,
            self::Amazonas => Tone::Success,
            self::Amapa => Tone::Success,
            self::Bahia => Tone::Warning,
            self::Ceara => Tone::Warning,
            self::DistritoFederal => Tone::Info,
            self::EspiritoSanto => Tone::Primary,
            self::Goias => Tone::Info,
            self::Maranhao => Tone::Warning,
            self::MinasGerais => Tone::Primary,
            self::MatoGrossoDoSul => Tone::Info,
            self::MatoGrosso => Tone::Info,
            self::Para => Tone::Success,
            self::Paraiba => Tone::Warning,
            self::Pernambuco => Tone::Warning,
            self::Piaui => Tone::Warning,
            self::Parana => Tone::Neutral,
            self::RioDeJaneiro => Tone::Primary,
            self::RioGrandeDoNorte => Tone::Warning,
            self::Rondonia => Tone::Success,
            self::Roraima => Tone::Success,
            self::RioGrandeDoSul => Tone::Neutral,
            self::SantaCatarina => Tone::Neutral,
            self::Sergipe => Tone::Warning,
            self::SaoPaulo => Tone::Primary,
            self::Tocantins => Tone::Success,
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Acre => 'Região Norte',
            self::Alagoas => 'Região Nordeste',
            self::Amazonas => 'Região Norte',
            self::Amapa => 'Região Norte',
            self::Bahia => 'Região Nordeste',
            self::Ceara => 'Região Nordeste',
            self::DistritoFederal => 'Região Centro-Oeste',
            self::EspiritoSanto => 'Região Sudeste',
            self::Goias => 'Região Centro-Oeste',
            self::Maranhao => 'Região Nordeste',
            self::MinasGerais => 'Região Sudeste',
            self::MatoGrossoDoSul => 'Região Centro-Oeste',
            self::MatoGrosso => 'Região Centro-Oeste',
            self::Para => 'Região Norte',
            self::Paraiba => 'Região Nordeste',
            self::Pernambuco => 'Região Nordeste',
            self::Piaui => 'Região Nordeste',
            self::Parana => 'Região Sul',
            self::RioDeJaneiro => 'Região Sudeste',
            self::RioGrandeDoNorte => 'Região Nordeste',
            self::Rondonia => 'Região Norte',
            self::Roraima => 'Região Norte',
            self::RioGrandeDoSul => 'Região Sul',
            self::SantaCatarina => 'Região Sul',
            self::Sergipe => 'Região Nordeste',
            self::SaoPaulo => 'Região Sudeste',
            self::Tocantins => 'Região Norte',
        };
    }
}
