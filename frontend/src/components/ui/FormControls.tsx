import React, { useId, useState } from 'react';
import { Eye, EyeOff, Search } from 'lucide-react';

interface BaseFieldProps {
  label?: string;
  error?: string;
  hint?: string;
  required?: boolean;
}

type InputProps = BaseFieldProps & React.InputHTMLAttributes<HTMLInputElement>;

export const Input: React.FC<InputProps> = ({
  label,
  error,
  hint,
  required,
  id,
  className = '',
  ...rest
}) => {
  const generatedId = useId();
  const fieldId = id ?? generatedId;

  return (
    <div className="form-field">
      {label && (
        <label htmlFor={fieldId} className="form-label">
          {label}
          {required && <span className="form-required">*</span>}
        </label>
      )}
      <input
        id={fieldId}
        className={`form-control ${error ? 'error' : ''} ${className}`.trim()}
        aria-invalid={Boolean(error)}
        {...rest}
      />
      {error && <span className="form-error">{error}</span>}
      {!error && hint && <span className="form-hint">{hint}</span>}
    </div>
  );
};

export const PasswordInput: React.FC<InputProps> = ({
  label,
  error,
  hint,
  required,
  id,
  className = '',
  ...rest
}) => {
  const [visible, setVisible] = useState(false);
  const generatedId = useId();
  const fieldId = id ?? generatedId;

  return (
    <div className="form-field">
      {label && (
        <label htmlFor={fieldId} className="form-label">
          {label}
          {required && <span className="form-required">*</span>}
        </label>
      )}
      <div className="input-wrapper">
        <input
          id={fieldId}
          type={visible ? 'text' : 'password'}
          className={`form-control ${error ? 'error' : ''} ${className}`.trim()}
          style={{ paddingRight: '2.5rem' }}
          aria-invalid={Boolean(error)}
          {...rest}
        />
        <button
          type="button"
          className="input-action-right"
          onClick={() => setVisible((v) => !v)}
          aria-label={visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe'}
        >
          {visible ? <EyeOff size={17} /> : <Eye size={17} />}
        </button>
      </div>
      {error && <span className="form-error">{error}</span>}
      {!error && hint && <span className="form-hint">{hint}</span>}
    </div>
  );
};

interface SelectOption {
  value: string;
  label: string;
}

interface SelectProps extends BaseFieldProps, React.SelectHTMLAttributes<HTMLSelectElement> {
  options: SelectOption[];
  placeholder?: string;
}

export const Select: React.FC<SelectProps> = ({
  label,
  error,
  hint,
  required,
  options,
  placeholder,
  id,
  className = '',
  ...rest
}) => {
  const generatedId = useId();
  const fieldId = id ?? generatedId;

  return (
    <div className="form-field">
      {label && (
        <label htmlFor={fieldId} className="form-label">
          {label}
          {required && <span className="form-required">*</span>}
        </label>
      )}
      <select
        id={fieldId}
        className={`form-control ${error ? 'error' : ''} ${className}`.trim()}
        aria-invalid={Boolean(error)}
        {...rest}
      >
        {placeholder && <option value="">{placeholder}</option>}
        {options.map((opt) => (
          <option key={opt.value} value={opt.value}>
            {opt.label}
          </option>
        ))}
      </select>
      {error && <span className="form-error">{error}</span>}
      {!error && hint && <span className="form-hint">{hint}</span>}
    </div>
  );
};

interface SearchInputProps extends Omit<React.InputHTMLAttributes<HTMLInputElement>, 'onChange'> {
  value: string;
  onChange: (value: string) => void;
}

export const SearchInput: React.FC<SearchInputProps> = ({
  value,
  onChange,
  placeholder = 'Rechercher...',
  className = '',
  ...rest
}) => (
  <div className="input-wrapper" style={{ minWidth: 240 }}>
    <span className="input-icon-left">
      <Search size={16} />
    </span>
    <input
      type="search"
      value={value}
      onChange={(e) => onChange(e.target.value)}
      placeholder={placeholder}
      className={`form-control input-with-left-icon ${className}`.trim()}
      {...rest}
    />
  </div>
);

interface CheckboxProps extends React.InputHTMLAttributes<HTMLInputElement> {
  label: string;
}

export const Checkbox: React.FC<CheckboxProps> = ({ label, id, ...rest }) => {
  const generatedId = useId();
  const fieldId = id ?? generatedId;
  return (
    <label
      htmlFor={fieldId}
      style={{ display: 'inline-flex', alignItems: 'center', gap: '0.5rem', cursor: 'pointer', fontSize: '0.88rem' }}
    >
      <input
        id={fieldId}
        type="checkbox"
        style={{ width: 16, height: 16, accentColor: 'var(--accent-primary)', cursor: 'pointer' }}
        {...rest}
      />
      <span>{label}</span>
    </label>
  );
};

interface RadioProps extends React.InputHTMLAttributes<HTMLInputElement> {
  label: string;
}

export const Radio: React.FC<RadioProps> = ({ label, id, ...rest }) => {
  const generatedId = useId();
  const fieldId = id ?? generatedId;
  return (
    <label
      htmlFor={fieldId}
      style={{ display: 'inline-flex', alignItems: 'center', gap: '0.5rem', cursor: 'pointer', fontSize: '0.88rem' }}
    >
      <input
        id={fieldId}
        type="radio"
        style={{ width: 16, height: 16, accentColor: 'var(--accent-primary)', cursor: 'pointer' }}
        {...rest}
      />
      <span>{label}</span>
    </label>
  );
};

export const FormSection: React.FC<{
  title: string;
  description?: string;
  children: React.ReactNode;
}> = ({ title, description, children }) => (
  <section className="form-section">
    <h3 className="form-section-title">{title}</h3>
    {description && <p className="form-section-desc">{description}</p>}
    {children}
  </section>
);
