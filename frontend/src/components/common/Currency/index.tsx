import React from 'react';
import {formatCurrency} from "../../../utilites/currency.ts";
import {Product, ProductPrice} from "../../../types.ts";
import {t} from "@lingui/macro";
import {Popover} from "@mantine/core";
import {IconInfoCircle} from "@tabler/icons-react";

interface CurrencyProps {
    price?: number | null | undefined;
    currency?: string;
    strikeThrough?: boolean;
    className?: string;
    freeLabel?: string | null;
}

export const Currency: React.FC<CurrencyProps> = ({
                                                      price,
                                                      currency = 'USD',
                                                      strikeThrough,
                                                      className,
                                                      freeLabel,
                                                  }) => {
    if (!price) {
        return freeLabel ? freeLabel : formatCurrency(0, currency);
    }

    let formattedPrice = <>{formatCurrency(price, currency)}</>;

    if (strikeThrough) {
        formattedPrice = <s>{formattedPrice}</s>;
    }

    return (
        <span className={className}>
            {formattedPrice}
        </span>
    );
};

export const getDisplayPrice = (price: ProductPrice, taxAndServiceFeeDisplayType?: string): number => {
    const inclusiveTaxTotal = price.inclusive_tax_total || 0;
    const exclusiveTaxTotal = (price.tax_total || 0) - inclusiveTaxTotal;
    const totalTaxAndFees = exclusiveTaxTotal + (price.fee_total || 0);

    if (taxAndServiceFeeDisplayType === 'INCLUSIVE' || taxAndServiceFeeDisplayType === 'TAX_INCLUSIVE') {
        return Number(price.price) + totalTaxAndFees;
    }

    return Number(price.price);
};

export const getInclusiveFeeNote = (hasFees: boolean, hasTax: boolean): string => {
    if (hasFees && hasTax) {
        return t`incl. fees & tax`;
    }
    return hasFees ? t`incl. fees` : t`incl. tax`;
};

export const getExclusiveFeeNote = (formattedAmount: string, hasFees: boolean, hasTax: boolean): string => {
    if (hasFees && hasTax) {
        return t`+ ${formattedAmount} fees & tax`;
    }
    return hasFees ? t`+ ${formattedAmount} fees` : t`+ ${formattedAmount} tax`;
};

interface ProductPriceProps {
    product: Product;
    price: ProductPrice;
    currency?: string;
    className?: string;
    freeLabel?: string | null;
    taxAndServiceFeeDisplayType?: 'INCLUSIVE' | 'EXCLUSIVE' | 'TAX_INCLUSIVE';
    feeDisplay?: 'popover' | 'none';
}

export const ProductPriceDisplay: React.FC<ProductPriceProps> = ({
                                                                   product,
                                                                   price,
                                                                   currency = 'USD',
                                                                   className,
                                                                   freeLabel,
                                                                   taxAndServiceFeeDisplayType = 'EXCLUSIVE',
                                                                   feeDisplay = 'popover',
                                                               }) => {
    const inclusiveTaxTotal = price.inclusive_tax_total || 0;
    const taxTotal = price.tax_total || 0;
    const feeTotal = price.fee_total || 0;
    const exclusiveTaxTotal = taxTotal - inclusiveTaxTotal;
    const totalTaxAndFees = exclusiveTaxTotal + feeTotal;
    const displayPrice = getDisplayPrice(price, taxAndServiceFeeDisplayType);

    const orderedFees = [...(product.taxes || [])].sort((a, b) => a.type.localeCompare(b.type));
    const taxes = orderedFees.filter(f => f.type === 'TAX');
    const fees = orderedFees.filter(f => f.type === 'FEE');
    const feeDescriptions = orderedFees.map(fee => fee.name).join(', ');

    if (feeDisplay === 'none') {
        if (displayPrice === 0 && totalTaxAndFees === 0) {
            return <span className={className}>{freeLabel || t`Free`}</span>;
        }

        return (
            <span className={className}>
                <span className={'hi-price-amount'}>{formatCurrency(displayPrice, currency)}</span>
            </span>
        );
    }

    const getTextAppendage = () => {
        if (taxAndServiceFeeDisplayType === 'INCLUSIVE') {
            return `incl. ${feeDescriptions}`;
        } else if (taxAndServiceFeeDisplayType === 'TAX_INCLUSIVE') {
            const taxNames = taxes.map(tax => tax.name).join(', ');
            const feeNames = fees.map(fee => fee.name).join(', ');
            const parts = [];
            if (taxNames) parts.push(`incl. ${taxNames}`);
            if (feeTotal > 0 && feeNames) parts.push(`excl. ${formatCurrency(feeTotal, currency)} ${feeNames}`);
            return parts.join(', ');
        } else {
            const formattedFees = formatCurrency(totalTaxAndFees, currency);
            return `excl. ${formattedFees} ${feeDescriptions}`;
        }
    };

    const appendedText = totalTaxAndFees === 0 ? '' : (
        <>
            <Popover>
                <Popover.Target>
                    <span style={{cursor: 'pointer'}}> <IconInfoCircle size={18}/> </span>
                </Popover.Target>
                <Popover.Dropdown>
                    {getTextAppendage()}
                </Popover.Dropdown>
            </Popover>
        </>
    );

    const formattedPrice = formatCurrency(displayPrice, currency);

    if (displayPrice === 0 && totalTaxAndFees === 0) {
        return <span className={className}>{freeLabel || t`Free`}</span>;
    }

    return (
        <div className={className}>
            <div>{formattedPrice}</div>
            <div>{appendedText}</div>
        </div>
    );
};