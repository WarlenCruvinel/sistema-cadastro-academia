import { cpfValido, somenteDigitos } from './cpf.js';
const normalizar = (v) => String(v ?? '').trim().replace(/\s+/g, ' ');
function validarNome(v, rotulo) {
  if (!v) return `O ${rotulo} é obrigatório.`;
  if (v.length < 3) return `O ${rotulo} deve ter no mínimo 3 caracteres.`;
  if (v.length > 120) return `O ${rotulo} deve ter no máximo 120 caracteres.`;
  if (!/^[\p{L}][\p{L} '.-]*$/u.test(v)) return `O ${rotulo} contém caracteres inválidos.`;
  return null;
}
export function validarPessoa(dados) {
  const erros = {};
  const cpf = somenteDigitos(dados.cpf);
  const rg = String(dados.rg ?? '').trim();
  const validacoes = {
    nome: validarNome(normalizar(dados.nome), 'nome'),
    cpf: cpf === '' ? 'O CPF é obrigatório.' : cpf.length !== 11 ? 'O CPF deve conter 11 dígitos.' : !cpfValido(cpf) ? 'O CPF informado é inválido.' : null,
    rg: rg === '' ? 'O RG é obrigatório.' : rg.length < 4 || rg.length > 20 ? 'O RG deve ter entre 4 e 20 caracteres.' : !/^[A-Za-z0-9./\- ]+$/.test(rg) ? 'O RG contém caracteres inválidos.' : null,
    nome_genitora: validarNome(normalizar(dados.nome_genitora), 'nome da genitora'),
  };
  const telefone = String(dados.telefone ?? '').trim();
  if (telefone && !/^[0-9+() .-]{8,20}$/.test(telefone)) validacoes.telefone = 'Informe um telefone válido.';
  if (dados.data_nascimento) {
    const data = new Date(`${dados.data_nascimento}T00:00:00`);
    if (Number.isNaN(data.getTime()) || data > new Date()) validacoes.data_nascimento = 'Informe uma data de nascimento válida.';
  }
  Object.entries(validacoes).forEach(([campo, mensagem]) => { if (mensagem) erros[campo] = mensagem; });
  return erros;
}
